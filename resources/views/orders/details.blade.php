<?php

declare(strict_types=1);

?>
<a href="{{ route($admin ? 'admin.orders.index' : 'orders.index') }}">Back to Orders</a>
<h1 class="mt-3">Order {{ $order->order_number }}</h1>
<div class="row g-4 mb-4">
    <section class="col-md-6">
        <h2>Shipping Address</h2>
        @if ($admin)
            <p>{{ $order->user->name }} · {{ $order->user->email }}</p>
        @endif
        <address>
            {{ $order->shippingAddress->street }}<br>
            {{ $order->shippingAddress->city }}, {{ $order->shippingAddress->country }} {{ $order->shippingAddress->zip }}
        </address>
    </section>
    <section class="col-md-6">
        <h2>Order Status</h2>
        <p>Placed {{ $order->order_date->format('d M Y, H:i') }} UTC</p>
        @include('orders.status')
    </section>
</div>
<h2>Order Items</h2>
<div class="table-responsive">
    <table class="table">
        <thead class="table-light"><tr><th>Product</th><th>Unit Price</th><th>Quantity</th><th>Subtotal</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product->name }}</td>
                    <td>@include('partials.price', ['amount' => $item->unit_price])</td>
                    <td>{{ $item->quantity }}</td>
                    <td>@include('partials.price', ['amount' => $item->line_total])</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="3">Total</th><td class="fw-bold">@include('partials.price', ['amount' => $order->total_amount])</td></tr></tfoot>
    </table>
</div>
