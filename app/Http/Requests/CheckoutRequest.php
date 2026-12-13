<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        return $this->session()->get('cart')
            ? ['shipping_address_id' => ['required', 'integer', 'min:1']]
            : [];
    }
}
