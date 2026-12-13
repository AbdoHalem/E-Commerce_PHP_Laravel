<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Product Catalog')
@section('content')
    <h1 class="visually-hidden">Product Catalog</h1>
    <div class="row g-4">
        <aside class="col-md-3">
            <nav class="list-group filters" aria-label="Categories">
                <div class="list-group-item bg-dark text-white fw-bold d-none d-md-block"><i class="bi bi-list-ul"></i> Categories</div>
                <a class="list-group-item list-group-item-action {{ request()->integer('category_id') ? '' : 'active fw-bold' }}"
                   href="{{ route('catalog.index', request()->only('q', 'sort')) }}">All Products</a>
                @foreach ($categories as $category)
                    <a class="list-group-item list-group-item-action {{ request()->integer('category_id') === $category->id ? 'active fw-bold' : '' }}"
                       href="{{ route('catalog.index', ['category_id' => $category->id] + request()->only('q', 'sort')) }}">{{ $category->name }}</a>
                @endforeach
            </nav>
        </aside>
        <div class="col-md-9">
            <form class="row g-2 mb-4" action="{{ route('catalog.index') }}" method="get" role="search">
                @if (request()->integer('category_id'))
                    <input type="hidden" name="category_id" value="{{ request()->integer('category_id') }}">
                @endif
                <div class="col-lg-8">
                    <div class="input-group">
                        <input class="form-control" type="search" name="q" maxlength="255" placeholder="Search for products..."
                               aria-label="Search for products" value="{{ is_string(request('q')) ? request('q') : '' }}">
                        <button class="btn btn-primary px-4"><i class="bi bi-search"></i> Search</button>
                    </div>
                </div>
                <div class="col-lg-4">
                    <select class="form-select fw-semibold" name="sort" aria-label="Sort products" data-auto-submit>
                        <option value="">Sort by Newest First</option>
                        @foreach (['price_asc' => 'Price low to high', 'price_desc' => 'Price high to low', 'name_asc' => 'Name A to Z', 'date_desc' => 'Date newest first', 'date_asc' => 'Date oldest first'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('sort') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mb-4">
                @forelse ($products as $product)
                    <div class="col">
                        <article class="card h-100">
                            <a href="{{ route('catalog.show', $product) }}">
                                <img loading="lazy" class="card-img-top product-photo p-3" src="{{ $product->image_url }}" alt="{{ $product->name }}">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <h2 class="card-title text-truncate mb-1" title="{{ $product->name }}">{{ $product->name }}</h2>
                                <p class="fs-5 fw-bold text-success">@include('partials.price', ['amount' => $product->price])</p>
                                <div class="mt-auto d-flex align-items-center justify-content-between">
                                    <a class="btn btn-sm btn-outline-dark" href="{{ route('catalog.show', $product) }}">Details</a>
                                    @if ($product->stock_quantity > 0)
                                        <form action="{{ route('cart.add', $product) }}" method="post">
                                            @csrf
                                            <input type="hidden" name="quantity" value="1">
                                            <button class="btn btn-sm btn-primary" aria-label="Add {{ $product->name }} to cart"><i class="bi bi-cart-plus"></i> Add</button>
                                        </form>
                                    @else
                                        <span class="text-danger">Out of stock</span>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12 w-100 text-center py-5">
                        <h2><i class="bi bi-emoji-frown"></i> No products found.</h2>
                        <a href="{{ route('catalog.index') }}">Clear filters</a>
                    </div>
                @endforelse
            </div>
            {{ $products->links() }}
        </div>
    </div>
@endsection
