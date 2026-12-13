<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100', Rule::unique(Category::class)->ignore($this->route('category'))],
            'parent_id' => ['bail', 'nullable', 'integer', Rule::exists(Category::class, 'id')],
        ];
    }
}
