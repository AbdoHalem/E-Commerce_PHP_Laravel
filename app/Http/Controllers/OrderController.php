<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\AddressService;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders, private readonly CartService $cart) {}

    public function index(Request $request): View
    {
        return view('orders.index', ['orders' => $this->orders->history($request->user())]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        return view('orders.show', ['order' => $order->load(['shippingAddress', 'items.product'])]);
    }

    public function checkout(Request $request, AddressService $addresses): View|RedirectResponse
    {
        if (! $this->cart->contents()) {
            return to_route('catalog.index');
        }

        return view('checkout.index', [
            ...$this->cart->summary(refresh: true),
            'addresses' => $addresses->list($request->user()),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        if (! $this->cart->contents()) {
            return to_route('catalog.index');
        }

        $order = $this->orders->checkout($request->user(), $request->integer('shipping_address_id'));

        return to_route('orders.index')->with('success', "Order {$order->order_number} placed successfully.");
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        $this->orders->cancel($request->user(), $order);

        return to_route('orders.index')->with('success', 'Your order has been cancelled.');
    }
}
