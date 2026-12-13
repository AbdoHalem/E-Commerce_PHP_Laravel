<?php

declare(strict_types=1);

?>
<span class="badge text-bg-{{ match ($order->status) {
    \App\Enums\OrderStatus::Pending => 'warning',
    \App\Enums\OrderStatus::Processing => 'info',
    \App\Enums\OrderStatus::Shipped => 'primary',
    \App\Enums\OrderStatus::Delivered => 'success',
    \App\Enums\OrderStatus::Cancelled => 'danger',
} }}">{{ $order->status->name }}</span>
