<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
    <h1>Secure Checkout</h1>
    <form method="post" action="{{ route('checkout.store') }}" class="row g-4">
        @csrf
        <div class="col-lg-7">
            <section class="card">
                <h2 class="card-header">Shipping Information</h2>
                <div class="card-body">
                    @if ($addresses->isEmpty())
                        <p>Add a shipping address to continue.</p>
                    @else
                        <label for="shipping_address_id" class="form-label">Shipping Address</label>
                        <select class="form-select mb-3" id="shipping_address_id" name="shipping_address_id" required>
                            <option value="">Choose an address</option>
                            @foreach ($addresses as $address)
                                <option value="{{ $address->id }}" @selected(old('shipping_address_id', $address->is_default ? $address->id : null) == $address->id)>
                                    {{ $address->street }}, {{ $address->city }}, {{ $address->country }} {{ $address->zip }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                    <a href="{{ route('addresses.create', ['return_url' => '/checkout']) }}">Add a New Address</a>
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="card">
                <h2 class="card-header">Order Summary</h2>
                <div class="card-body">
                    @foreach ($items as $item)
                        <p class="d-flex justify-content-between gap-2">
                            <span>{{ $item['name'] }} × {{ $item['quantity'] }}</span>
                            @include('partials.price', ['amount' => $item['line_total']])
                        </p>
                    @endforeach
                    <p class="d-flex justify-content-between border-top pt-3 fw-bold">Total @include('partials.price', ['amount' => $total])</p>
                    <button class="btn btn-success w-100 mb-3" @disabled($addresses->isEmpty())>Place Order</button>
                    <a href="{{ route('cart.index') }}">Return to Cart</a>
                </div>
            </section>
        </div>
    </form>
@endsection
