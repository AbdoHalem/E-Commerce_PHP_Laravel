<?php

declare(strict_types=1);

?>
<form class="card form-panel" action="{{ $address ? route('addresses.update', $address) : route('addresses.store') }}" method="post">
    @csrf
    @if ($address)
        @method('PUT')
    @elseif (old('return_url', request('return_url')) === '/checkout')
        <input type="hidden" name="return_url" value="/checkout">
    @endif
    <h1 class="card-header h4 p-3">{{ $address ? 'Edit Address' : 'Add a New Shipping Address' }}</h1>
    <div class="card-body">
        @if ($address?->orders_exists)
            <p>Orders use this address. You can set it as your default or <a href="{{ route('addresses.create') }}">add a new address</a>.</p>
        @endif
        @foreach (['country' => ['Country', 50, 'country-name'], 'city' => ['City', 50, 'address-level2'], 'street' => ['Street', 100, 'street-address'], 'zip' => ['ZIP Code', 20, 'postal-code']] as $field => [$label, $limit, $autocomplete])
            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
            <input class="form-control mb-3" name="{{ $field }}" id="{{ $field }}" autocomplete="{{ $autocomplete }}"
                   value="{{ old($field, $address?->{$field}) }}" maxlength="{{ $limit }}" @readonly($address?->orders_exists) required>
        @endforeach
        <label class="mb-3">
            <input type="checkbox" class="form-check-input" name="is_default" value="1" @checked(old('is_default', $address?->is_default))>
            Set as default address
        </label>
        <div class="d-flex gap-2">
            <button class="btn btn-primary">Save Address</button>
            <a class="btn btn-outline-secondary" href="{{ route(old('return_url', request('return_url')) === '/checkout' ? 'checkout.index' : 'addresses.index') }}">Cancel</a>
        </div>
    </div>
</form>
