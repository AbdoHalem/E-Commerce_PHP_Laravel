<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Order Details')
@section('content')
    @include('orders.details', ['admin' => true])
    @if ($order->status->transitions())
        <form action="{{ route('admin.orders.status', $order) }}" method="post" class="d-flex gap-2 flex-wrap align-items-center" data-confirm="Update the status of this order?">
            @csrf
            @method('PATCH')
            <label class="fw-semibold" for="status">New status</label>
            <select class="form-select w-auto" id="status" name="status" required>
                <option value="">Choose status</option>
                @foreach ($order->status->transitions() as $status)
                    <option value="{{ $status->value }}">{{ $status->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">Update Status</button>
        </form>
    @endif
@endsection
