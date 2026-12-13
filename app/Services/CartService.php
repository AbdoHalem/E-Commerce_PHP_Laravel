<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

final readonly class CartService
{
    public function add(Product $product, int $quantity): void
    {
        $current = $this->contents()[$product->id]['quantity'] ?? 0;
        $this->save($product, $quantity, $current);
    }

    public function update(Product $product, int $quantity): void
    {
        abort_unless(isset($this->contents()[$product->id]), 404);
        $this->save($product, $quantity);
    }

    private function save(Product $product, int $quantity, int $current = 0): void
    {
        abort_unless($product->is_active, 404);
        if ($quantity < 1 || $quantity > $product->stock_quantity - $current) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$product->stock_quantity} units of {$product->name} are available.",
            ]);
        }

        session()->put("cart.{$product->id}", [
            'quantity' => $quantity + $current,
            'price' => $product->price,
        ]);
    }

    public function remove(int $productId): void
    {
        session()->forget("cart.{$productId}");
    }

    public function clear(): void
    {
        session()->forget('cart');
    }

    public function contents(): array
    {
        return session()->get('cart', []);
    }

    public function summary(bool $refresh = false): array
    {
        $cart = $this->contents();
        $products = Product::whereKey(array_keys($cart))->where('is_active', true)
            ->get(['id', 'name', 'price', 'image_url', 'stock_quantity'])->keyBy('id');
        $items = [];
        $total = '0.00';
        $changed = false;

        foreach ($cart as $productId => $entry) {
            $product = $products->get($productId);
            $price = (string) $entry['price'];
            if ($refresh && $product && bccomp($price, $product->price, 2) !== 0) {
                $price = $product->price;
                session()->put("cart.{$productId}.price", $price);
                $changed = true;
            }

            $lineTotal = bcmul($price, (string) $entry['quantity'], 2);
            $total = bcadd($total, $lineTotal, 2);
            $items[] = [
                'product_id' => $productId,
                'name' => $product?->name ?? 'Unavailable product',
                'quantity' => $entry['quantity'],
                'price' => $price,
                'line_total' => $lineTotal,
                'image_url' => $product?->image_url ?? '/images/products/default.svg',
                'stock_quantity' => $product?->stock_quantity ?? 0,
            ];
        }

        if ($changed) {
            session()->now('warning', 'Some product prices were updated to reflect current store prices.');
        }

        return compact('items', 'total');
    }
}
