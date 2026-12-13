<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RemoveCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (int) $this->route('product') > 0;
    }
}
