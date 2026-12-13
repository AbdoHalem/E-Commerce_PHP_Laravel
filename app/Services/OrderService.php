<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class OrderService
{
    public function __construct(private CartService $cart) {}

    public function history(User $user): LengthAwarePaginator
    {
        return $user->orders()->with(['shippingAddress', 'items.product'])
            ->latest('order_date')->latest('id')->paginate(10);
    }

    public function checkout(User $user, int $addressId): Order
    {
        $cart = $this->cart->contents();
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        try {
            $order = DB::transaction(function () use ($user, $addressId, $cart): Order {
                $address = $user->addresses()->lockForUpdate()->find($addressId);
                if (! $address) {
                    throw ValidationException::withMessages(['shipping_address_id' => 'Please select a valid shipping address.']);
                }

                $products = Product::whereIn('id', array_keys($cart))->orderBy('id')->lockForUpdate()->get();
                if ($products->count() !== count($cart)) {
                    throw ValidationException::withMessages(['cart' => 'A product is no longer available.']);
                }

                $total = '0.00';
                $items = [];
                foreach ($products as $product) {
                    $quantity = $cart[$product->id]['quantity'] ?? null;
                    if (! $product->is_active || ! is_int($quantity) || $quantity < 1 || $quantity > $product->stock_quantity) {
                        throw ValidationException::withMessages(['cart' => "{$product->name} is unavailable in the requested quantity."]);
                    }

                    $lineTotal = bcmul($product->price, (string) $quantity, 2);
                    $total = bcadd($total, $lineTotal, 2);
                    $items[] = [
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'unit_price' => $product->price,
                        'line_total' => $lineTotal,
                    ];

                    $updated = Product::whereKey($product->id)->where('version', $product->version)
                        ->where('stock_quantity', '>=', $quantity)->where('is_active', true)
                        ->decrement('stock_quantity', $quantity, ['version' => $product->version + 1]);
                    if ($updated !== 1) {
                        throw ValidationException::withMessages(['cart' => 'Stock changed. Please review your cart.']);
                    }
                }

                do {
                    $number = 'ORD-'.strtoupper(bin2hex(random_bytes(3)));
                } while (Order::where('order_number', $number)->exists());

                $order = $user->orders()->create([
                    'shipping_address_id' => $address->id,
                    'order_number' => $number,
                    'order_date' => now('UTC'),
                    'status' => OrderStatus::Pending,
                    'total_amount' => $total,
                ]);
                $order->items()->createMany($items);

                return $order;
            }, 3);
        } catch (QueryException $exception) {
            report($exception);
            throw ValidationException::withMessages(['cart' => 'Could not place your order. Please review your cart and try again.']);
        }

        $this->cart->clear();

        return $order;
    }

    public function cancel(User $user, Order $order): void
    {
        $this->changeStatus($order, OrderStatus::Cancelled, $user);
    }

    public function transition(Order $order, OrderStatus $status): void
    {
        $this->changeStatus($order, $status);
    }

    private function changeStatus(Order $order, OrderStatus $status, ?User $customer = null): void
    {
        try {
            DB::transaction(function () use ($order, $status, $customer): void {
                $locked = Order::lockForUpdate()->findOrFail($order->id);
                if ($customer) {
                    abort_unless($locked->user_id === $customer->id, 403);
                    if ($locked->status !== OrderStatus::Pending) {
                        throw ValidationException::withMessages(['status' => 'Only pending orders can be cancelled.']);
                    }
                }

                if (! in_array($status, $locked->status->transitions(), true)) {
                    throw ValidationException::withMessages(['status' => 'This status change is not allowed.']);
                }

                $updated = Order::whereKey($locked->id)->where('status', $locked->status->value)
                    ->update(['status' => $status->value]);
                if ($updated !== 1) {
                    throw ValidationException::withMessages(['status' => 'Order status changed. Please refresh and try again.']);
                }

                if ($status === OrderStatus::Cancelled) {
                    foreach ($locked->items()->orderBy('product_id')->get() as $item) {
                        $updated = Product::whereKey($item->product_id)->increment('stock_quantity', $item->quantity, [
                            'version' => DB::raw('version + 1'),
                        ]);
                        if ($updated !== 1) {
                            throw ValidationException::withMessages(['status' => 'Unable to restore the ordered products.']);
                        }
                    }
                }
            }, 3);
        } catch (QueryException $exception) {
            report($exception);
            throw ValidationException::withMessages(['status' => 'Could not update this order. Please refresh and try again.']);
        }
    }
}
