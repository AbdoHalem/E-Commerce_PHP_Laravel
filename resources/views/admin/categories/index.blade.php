<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Manage Categories')
@section('content')
    <div class="d-flex gap-2 align-items-start justify-content-between mb-4 flex-wrap">
        <h1 class="mb-0"><i class="bi bi-tags"></i> Manage Categories</h1>
        <a class="btn btn-primary" href="{{ route('admin.categories.create') }}">Create Category</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead class="table-dark"><tr><th>Name</th><th>Parent</th><th>Subcategories</th><th>Products</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <th scope="row">{{ $category->name }}</th>
                        <td>{{ $category->parent?->name ?? 'None' }}</td>
                        <td>{{ $category->children_count }}</td>
                        <td>{{ $category->products_count }}</td>
                        <td>@include('admin.actions', ['entry' => $category, 'resource' => 'categories'])</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $categories->links() }}
@endsection
