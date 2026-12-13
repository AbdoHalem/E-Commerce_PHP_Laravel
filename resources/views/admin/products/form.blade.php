<?php

declare(strict_types=1);

?>
<form method="post" action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
      enctype="multipart/form-data" class="card form-panel">
    @csrf
    @if ($product)
        @method('PUT')
        <input type="hidden" name="version" value="{{ old('version', $product->version) }}">
    @endif
    <h1 class="h4 card-header p-3">{{ $product ? 'Edit Product' : 'Create New Product' }}</h1>
    <div class="card-body">
        <label class="form-label" for="name">Product Name</label>
        <input class="form-control mb-3" name="name" id="name" maxlength="100" value="{{ old('name', $product?->name) }}" required>
        <div class="row">
            <div class="col-sm-6">
                <label class="form-label" for="sku">SKU</label>
                <input class="form-control mb-3" name="sku" id="sku" maxlength="50" value="{{ old('sku', $product?->sku) }}" required>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="category_id">Category</label>
                <select class="form-select mb-3" name="category_id" id="category_id" required>
                    <option value="">Select Category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product?->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="price">Price (EGP)</label>
                <input type="number" class="form-control mb-3" name="price" id="price" min="0.01" max="1000000" step="0.01" value="{{ old('price', $product?->price) }}" required>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="stock_quantity">Stock Quantity</label>
                <input type="number" class="form-control mb-3" name="stock_quantity" id="stock_quantity" min="0" max="10000" value="{{ old('stock_quantity', $product?->stock_quantity) }}" required>
            </div>
        </div>
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control mb-3" id="description" name="description" maxlength="10000" rows="4">{{ old('description', $product?->description) }}</textarea>
        <label class="form-label" for="image">Product Image</label>
        @if ($product)
            <img class="thumbnail d-block mb-2" src="{{ $product->image_url }}" alt="Current image">
        @endif
        <input class="form-control" type="file" name="image" id="image" accept=".jpg,.jpeg,.png,.webp" aria-describedby="formats">
        <p class="form-text" id="formats">JPEG, PNG or WebP up to 5 MiB. Leave empty to keep the current image.</p>
        <input type="hidden" name="is_active" value="0">
        <label class="mb-3">
            <input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))>
            Active
        </label>
        <div>
            <button class="btn btn-primary">Save Product</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div>
</form>
