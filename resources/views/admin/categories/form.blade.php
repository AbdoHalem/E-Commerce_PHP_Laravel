<?php

declare(strict_types=1);

?>
<form method="post" action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card form-panel">
    @csrf
    @if ($category)
        @method('PUT')
    @endif
    <h1 class="h4 card-header p-3">{{ $category ? 'Edit Category' : 'Create New Category' }}</h1>
    <div class="card-body">
        <label class="form-label" for="name">Category Name</label>
        <input class="form-control mb-3" name="name" id="name" maxlength="100" value="{{ old('name', $category?->name) }}" required>
        <label class="form-label" for="parent_id">Parent Category</label>
        <select class="form-select mb-4" name="parent_id" id="parent_id">
            <option value="">No parent</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected(old('parent_id', $category?->parent_id) == $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary">Save Category</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
