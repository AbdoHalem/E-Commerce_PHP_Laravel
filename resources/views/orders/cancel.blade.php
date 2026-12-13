<?php

declare(strict_types=1);

?>
@if ($order->status === \App\Enums\OrderStatus::Pending)
    <form action="{{ route('orders.cancel', $order) }}" method="post" data-confirm="Cancel order {{ $order->order_number }}?">
        @csrf
        @method('PATCH')
        <button class="btn btn-sm btn-outline-danger text-nowrap">Cancel Order</button>
    </form>
@endif
