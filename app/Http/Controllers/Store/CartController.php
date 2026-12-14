<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddToCartRequest;
use App\Http\Requests\Store\UpdateCartItemRequest;
use App\Models\Analytic;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\AnalyticsTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request, AnalyticsTracker $analytics): Response
    {
        /** @var User $user */
        $user = $request->user();
        $cart = $user->getOrCreateActiveCart();
        $cart->load('items.product.category');

        $analytics->track(Analytic::KEY_CART_VIEWED, [
            'user_id' => $user->id,
            'request' => $request,
            'value' => $cart->totalAmount(),
            'metadata' => [
                'cart_id' => $cart->id,
                'item_count' => $cart->totalItems(),
                'product_ids' => $cart->items->pluck('product_id')->values()->all(),
            ],
        ]);

        return Inertia::render('cart/Index', [
            'cart' => [
                'id' => $cart->id,
                'total' => $cart->totalAmount(),
                'total_items' => $cart->totalItems(),
                'items' => $cart->items->map(fn (CartItem $item): array => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => $item->subtotal(),
                    'product' => $item->product,
                ])->values(),
            ],
        ]);
    }

    public function store(AddToCartRequest $request, AnalyticsTracker $analytics): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var Product $product */
        $product = Product::query()->findOrFail($request->integer('product_id'));

        if (! $product->is_active || $product->stock < 1) {
            return back()->withErrors([
                'quantity' => 'Este producto no está disponible actualmente.',
            ]);
        }

        $quantity = $request->integer('quantity');
        $cart = $user->getOrCreateActiveCart();

        /** @var CartItem|null $existingItem */
        $existingItem = $cart->items()->where('product_id', $product->id)->first();
        $newQuantity = $existingItem !== null ? $existingItem->quantity + $quantity : $quantity;

        if ($newQuantity > $product->stock) {
            return back()->withErrors([
                'quantity' => "Solo hay {$product->stock} unidades disponibles en stock.",
            ]);
        }

        if ($existingItem !== null) {
            $existingItem->update([
                'quantity' => $newQuantity,
                'unit_price' => $product->price,
            ]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $newQuantity,
                'unit_price' => $product->price,
            ]);
        }

        $analytics->track(Analytic::KEY_CART_ITEM_ADDED, [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'request' => $request,
            'value' => round((float) $product->price * $quantity, 2),
            'metadata' => [
                'cart_id' => $cart->id,
                'quantity_added' => $quantity,
                'total_quantity' => $newQuantity,
                'unit_price' => (float) $product->price,
            ],
        ]);

        if ($request->boolean('buy_now')) {
            return to_route('checkout.create');
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "{$product->name} añadido al carrito.",
        ]);

        return back();
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem, AnalyticsTracker $analytics): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($cartItem->cart?->user_id === $user->id && $cartItem->cart->status === Cart::STATUS_ACTIVE, 403);

        $product = $cartItem->product;
        $quantity = $request->integer('quantity');

        if ($product === null || ! $product->is_active || $quantity > $product->stock) {
            $available = $product->stock ?? 0;

            return back()->withErrors([
                'quantity' => "Stock insuficiente. Disponibles: {$available}.",
            ]);
        }

        $previousQuantity = $cartItem->quantity;

        $cartItem->update([
            'quantity' => $quantity,
            'unit_price' => $product->price,
        ]);

        $analytics->track(Analytic::KEY_CART_ITEM_UPDATED, [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'request' => $request,
            'value' => $cartItem->subtotal(),
            'metadata' => [
                'cart_id' => $cartItem->cart_id,
                'previous_quantity' => $previousQuantity,
                'new_quantity' => $quantity,
            ],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Cantidad actualizada.',
        ]);

        return back();
    }

    public function destroy(Request $request, CartItem $cartItem, AnalyticsTracker $analytics): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($cartItem->cart?->user_id === $user->id && $cartItem->cart->status === Cart::STATUS_ACTIVE, 403);

        $analytics->track(Analytic::KEY_CART_ITEM_REMOVED, [
            'user_id' => $user->id,
            'product_id' => $cartItem->product_id,
            'request' => $request,
            'value' => $cartItem->subtotal(),
            'metadata' => [
                'cart_id' => $cartItem->cart_id,
                'quantity' => $cartItem->quantity,
            ],
        ]);

        $cartItem->delete();

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Producto eliminado del carrito.',
        ]);

        return back();
    }

    public function clear(Request $request, AnalyticsTracker $analytics): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $cart = $user->activeCart()->with('items')->first();

        if ($cart !== null) {
            foreach ($cart->items as $item) {
                $analytics->track(Analytic::KEY_CART_ITEM_REMOVED, [
                    'user_id' => $user->id,
                    'product_id' => $item->product_id,
                    'request' => $request,
                    'value' => $item->subtotal(),
                    'metadata' => [
                        'cart_id' => $cart->id,
                        'quantity' => $item->quantity,
                        'reason' => 'cart_cleared',
                    ],
                ]);
            }

            $cart->items()->delete();
        }

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Carrito vaciado.',
        ]);

        return back();
    }
}
