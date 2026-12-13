<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Saved Addresses')
@section('content')
    <div class="d-flex gap-2 flex-wrap justify-content-between align-items-start mb-4">
        <h1 class="mb-0">Saved Addresses</h1>
        <a class="btn btn-primary" href="{{ route('addresses.create') }}">Add Address</a>
    </div>
    <div class="row g-3">
        @forelse ($addresses as $address)
            <div class="col-md-6 col-lg-4">
                <article class="card h-100">
                    <h2 class="card-header d-flex justify-content-between">
                        {{ $address->city }}
                        @if ($address->is_default)
                            <span class="badge text-bg-success">Default</span>
                        @endif
                    </h2>
                    <div class="card-body">{{ $address->street }}<br>{{ $address->country }}, {{ $address->zip }}</div>
                    <div class="card-footer d-flex gap-2">
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('addresses.edit', $address) }}">Edit</a>
                        @unless ($address->orders_exists)
                            <form method="post" action="{{ route('addresses.destroy', $address) }}" data-confirm="Delete this address?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        @endunless
                    </div>
                </article>
            </div>
        @empty
            <p>You have no saved addresses.</p>
        @endforelse
    </div>
@endsection
