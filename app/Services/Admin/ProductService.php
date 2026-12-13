<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Services\ImageStorageService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class ProductService
{
    public function __construct(private ImageStorageService $images) {}

    public function save(Product $product, ProductData $data): void
    {
        // Keep the external upload outside row locks. Compensate if the write fails.
        $upload = $data->image ? $this->upload($data->image) : null;

        try {
            $previous = DB::transaction(function () use ($product, $data, $upload): ?string {
                if (! Category::whereKey($data->attributes['category_id'])->sharedLock()->first(['id'])) {
                    throw ValidationException::withMessages(['category_id' => 'This category is no longer available.']);
                }

                $attributes = $data->attributes;

                if (! $product->exists) {
                    $product->fill($attributes);
                    $product->image_url = $upload ?? Product::DEFAULT_IMAGE;
                    $product->save();

                    return null;
                }

                $current = Product::lockForUpdate()->findOrFail($product->id);
                if ($upload !== null) {
                    $attributes['image_url'] = $upload;
                }

                $attributes['version'] = $data->version + 1;
                $updated = Product::whereKey($current->id)->where('version', $data->version)->update($attributes);

                if (! $updated) {
                    throw ValidationException::withMessages(['version' => 'This product changed. Reload it before saving.']);
                }

                return $upload !== null && $upload !== $current->image_url ? $current->image_url : null;
            });
        } catch (Throwable $exception) {
            $this->discard($upload);

            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['sku' => 'This SKU is already in use.']);
            }

            throw $exception;
        }

        $this->discard($previous);
    }

    public function delete(Product $product): void
    {
        $image = DB::transaction(function () use ($product): ?string {
            $locked = Product::lockForUpdate()->findOrFail($product->id);

            if ($locked->orderItems()->exists()) {
                throw ValidationException::withMessages(['product' => 'This product belongs to an order. Deactivate it instead.']);
            }

            $locked->delete();

            return $locked->image_url;
        });

        $this->discard($image);
    }

    private function upload(UploadedFile $image): string
    {
        try {
            return $this->images->upload($image);
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages(['image' => 'The image could not be uploaded. Please try again.']);
        }
    }

    private function discard(?string $url): void
    {
        if (! $url || str_starts_with($url, '/images/')) {
            return;
        }

        try {
            $this->images->delete($url);
        } catch (Throwable $exception) {
            // A cleanup failure must not undo a completed product change.
            report($exception);
        }
    }
}
