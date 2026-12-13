<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Manage Products')
@section('content')
    <div class="d-flex gap-2 align-items-start justify-content-between mb-4 flex-wrap">
        <h1 class="mb-0"><i class="bi bi-box-seam"></i> Manage Products</h1>
        <a class="btn btn-primary" href="{{ route('admin.products.create') }}">Create Product</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead class="table-dark"><tr><th>Product</th><th>SKU</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <th scope="row">
                            <div class="d-flex align-items-center gap-2">
                                <img class="thumbnail" src="{{ $product->image_url }}" alt="" loading="lazy">
                                {{ $product->name }}
                            </div>
                        </th>
                        <td>{{ $product->sku }}</td>
                        <td>{{ $product->category->name }}</td>
                        <td>@include('partials.price', ['amount' => $product->price])</td>
                        <td>{{ $product->stock_quantity }}</td>
                        <td>{{ $product->is_active ? 'Active' : 'Inactive' }}</td>
                        <td>@include('admin.actions', ['entry' => $product, 'resource' => 'products'])</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No products yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
@endsection
