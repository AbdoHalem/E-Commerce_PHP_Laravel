<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Product Details')
@section('content')
    <a href="{{ route('catalog.index') }}"><i class="bi bi-arrow-left"></i> Back to catalog</a>
    <div class="row align-items-center g-5 mt-0">
        <div class="col-md-6">
            <img class="detail-photo w-100" src="{{ $product->image_url }}" alt="{{ $product->name }}">
        </div>
        <div class="col-md-6">
            <a href="{{ route('catalog.index', ['category_id' => $product->category_id]) }}">{{ $product->category->name }}</a>
            <h1 class="display-5 mt-2 mb-1">{{ $product->name }}</h1>
            <p class="text-body-secondary">SKU {{ $product->sku }}</p>
            <p class="fs-3 text-primary fw-bold">@include('partials.price', ['amount' => $product->price])</p>
            @if ($product->stock_quantity > 0)
                <p class="text-success">{{ $product->stock_quantity }} in stock</p>
                <form class="d-flex gap-2" method="post" action="{{ route('cart.add', $product) }}">
                    @csrf
                    <input type="number" name="quantity" aria-label="Quantity" class="form-control quantity" value="1" min="1" max="{{ $product->stock_quantity }}" required>
                    <button class="btn btn-primary"><i class="bi bi-cart-plus"></i> Add to Cart</button>
                </form>
            @else
                <p class="text-danger">Out of stock</p>
            @endif
            @if ($product->description)
                <h2 class="mt-4">Product Description</h2>
                <p class="description">{{ $product->description }}</p>
            @endif
        </div>
    </div>
@endsection
