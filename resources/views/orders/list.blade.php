<?php

declare(strict_types=1);

?>
<h1>{{ $admin ? 'Manage Customer Orders' : 'Order History' }}</h1>
@if ($orders->isEmpty())
    <p>No orders yet.</p>
@else
    <div class="table-responsive">
        <table class="table">
            <thead class="table-dark">
                <tr>
                    <th>Order</th>
                    @if ($admin)
                        <th>Customer</th>
                    @endif
                    <th>Order Date</th><th>Total</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <th scope="row">{{ $order->order_number }}</th>
                        @if ($admin)
                            <td>{{ $order->user->name }}</td>
                        @endif
                        <td>{{ $order->order_date->format('d M Y, H:i') }} UTC</td>
                        <td>@include('partials.price', ['amount' => $order->total_amount])</td>
                        <td>@include('orders.status')</td>
                        <td>
                            <div class="d-flex gap-2">
                                <a class="btn btn-outline-primary btn-sm" href="{{ route($admin ? 'admin.orders.show' : 'orders.show', $order) }}">Details</a>
                                @unless ($admin)
                                    @include('orders.cancel')
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endif
