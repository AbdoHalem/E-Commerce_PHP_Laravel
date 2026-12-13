<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\Admin\AdminPaginator;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class OrderController
{
    public function index(): View
    {
        $orders = AdminPaginator::paginate(
            Order::with(['user', 'shippingAddress'])->latest('order_date')->latest('id')
        );

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['user', 'shippingAddress', 'items.product']),
        ]);
    }

    public function status(UpdateOrderStatusRequest $request, Order $order, OrderService $service): RedirectResponse
    {
        $service->transition($order, $request->status());

        return to_route('admin.orders.show', $order)->with('success', 'Order status updated.');
    }
}
