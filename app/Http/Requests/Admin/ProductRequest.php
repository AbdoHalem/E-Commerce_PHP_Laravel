<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Services\Admin\ProductData;
use App\Services\ImageUploadValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        abort_if((int) $this->server('CONTENT_LENGTH') > 6_000_000, 413);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'category_id' => ['bail', 'required', 'integer', Rule::exists(Category::class, 'id')],
            'name' => ['required', 'string', 'max:100'],
            'sku' => ['bail', 'required', 'string', 'max:50', Rule::unique(Product::class)->ignore($product)],
            'price' => ['bail', 'required', 'numeric', 'decimal:0,2', 'between:0.01,1000000'],
            'stock_quantity' => ['required', 'integer', 'between:0,10000'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string', 'max:10000'],
            'image' => ['bail', 'nullable', 'file', 'max:5120', new ImageUploadValidator],
            'version' => $product ? ['required', 'integer', 'min:1'] : ['prohibited'],
        ];
    }

    public function productData(): ProductData
    {
        return new ProductData(
            attributes: [
                ...$this->safe()->only(['category_id', 'name', 'sku', 'price', 'stock_quantity']),
                'description' => $this->validated('description') ?? '',
                'is_active' => $this->boolean('is_active'),
            ],
            image: $this->file('image'),
            version: $this->route('product') ? $this->integer('version') : null,
        );
    }
}
