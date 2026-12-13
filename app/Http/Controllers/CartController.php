<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CartQuantityRequest;
use App\Http\Requests\RemoveCartItemRequest;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(): View
    {
        return view('cart.index', $this->cart->summary());
    }

    public function add(CartQuantityRequest $request, Product $product): RedirectResponse
    {
        $this->cart->add($product, $request->integer('quantity', 1));

        return to_route('cart.index')->with('success', 'Product added to your cart.');
    }

    public function update(CartQuantityRequest $request, Product $product): RedirectResponse
    {
        $this->cart->update($product, $request->integer('quantity'));

        return to_route('cart.index')->with('success', 'Your cart has been updated.');
    }

    public function remove(RemoveCartItemRequest $request, string $product): RedirectResponse
    {
        $this->cart->remove((int) $product);

        return to_route('cart.index')->with('success', 'Product removed from your cart.');
    }
}
