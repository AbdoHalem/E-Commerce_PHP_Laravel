<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Shopping Cart')
@section('content')
    <h1>Your Shopping Cart</h1>
    @if (empty($items))
        <p>Your cart is empty.</p>
    @else
        <div class="table-responsive">
            <table class="table">
                <thead class="table-light"><tr><th>Product</th><th>Unit Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr></thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>
                                <div class="d-flex gap-3 align-items-center">
                                    <img class="thumbnail" src="{{ $item['image_url'] }}" alt="">
                                    {{ $item['name'] }}
                                </div>
                            </td>
                            <td>@include('partials.price', ['amount' => $item['price']])</td>
                            <td>
                                @if ($item['stock_quantity'])
                                    <form class="d-flex gap-2" action="{{ route('cart.update', $item['product_id']) }}" method="post">
                                        @csrf
                                        @method('PATCH')
                                        <input class="form-control quantity" name="quantity" aria-label="Quantity for {{ $item['name'] }}" type="number" min="1"
                                               max="{{ $item['stock_quantity'] }}" value="{{ $item['quantity'] }}" required>
                                        <button class="btn btn-outline-primary btn-sm">Update</button>
                                    </form>
                                @else
                                    {{ $item['quantity'] }}
                                @endif
                                @if ($item['stock_quantity'] < $item['quantity'])
                                    <span class="text-danger">{{ $item['stock_quantity'] }} available</span>
                                @endif
                            </td>
                            <td>@include('partials.price', ['amount' => $item['line_total']])</td>
                            <td>
                                <form action="{{ route('cart.remove', $item['product_id']) }}" method="post" data-confirm="Remove this product from your cart?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="fs-4 text-end fw-bold">Total @include('partials.price', ['amount' => $total])</p>
    @endif
    <div class="d-flex gap-2 justify-content-between flex-wrap">
        <a class="btn btn-outline-dark" href="{{ route('catalog.index') }}">Continue Shopping</a>
        @if ($items)
            <a class="btn btn-success" href="{{ route('checkout.index') }}">Proceed to Checkout <i class="bi bi-arrow-right"></i></a>
        @endif
    </div>
@endsection
