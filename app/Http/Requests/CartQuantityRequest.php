<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CartQuantityRequest extends FormRequest
{
    public function rules(): array
    {
        return ['quantity' => [$this->isMethod('post') ? 'sometimes' : 'required', 'integer', 'min:1']];
    }
}
