<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final readonly class LocalImageStorageService implements ImageStorageService
{
    public function upload(UploadedFile $file): string
    {
        $path = $file->store('products', 'public');
        if ($path === false) {
            throw new RuntimeException('Unable to store the product image.');
        }

        return '/storage/'.$path;
    }

    public function delete(string $url): void
    {
        if (preg_match('~\A/storage/(products/[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp))\z~', $url, $matches)) {
            if (! Storage::disk('public')->delete($matches[1])) {
                throw new RuntimeException('Unable to delete the product image.');
            }
        }
    }
}
