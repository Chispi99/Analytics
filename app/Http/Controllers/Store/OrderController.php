<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreOrderRequest;
use App\Models\Analytic;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AnalyticsTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $orders = $user->orders()
            ->with('items.product')
            ->latest('placed_at')
            ->latest()
            ->paginate(10);

        return Inertia::render('orders/Index', [
            'orders' => $orders,
            'statusLabels' => Order::shippingStatuses(),
        ]);
    }

    public function create(Request $request, AnalyticsTracker $analytics): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $cart = $user->activeCart()->with('items.product.category')->first();

        if ($cart === null || $cart->items->isEmpty()) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'Tu carrito está vacío. Añade productos antes de finalizar la compra.',
            ]);

            return to_route('cart.index');
        }

        foreach ($cart->items as $item) {
            $analytics->track(Analytic::KEY_CHECKOUT_STARTED, [
                'user_id' => $user->id,
                'product_id' => $item->product_id,
                'request' => $request,
                'value' => $item->subtotal(),
                'metadata' => [
                    'cart_id' => $cart->id,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ],
            ]);
        }

        return Inertia::render('orders/Checkout', [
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
            'defaults' => [
                'shipping_name' => $user->name,
                'shipping_email' => $user->email,
                'shipping_phone' => $user->phone ?? '',
                'shipping_address' => $user->shipping_address ?? '',
                'shipping_city' => $user->city ?? '',
                'shipping_postal_code' => $user->postal_code ?? '',
            ],
        ]);
    }

    public function store(StoreOrderRequest $request, AnalyticsTracker $analytics): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $order = DB::transaction(function () use ($request, $user): Order {
            $cart = $user->activeCart()->with('items')->lockForUpdate()->first();

            if ($cart === null || $cart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Tu carrito está vacío.',
                ]);
            }

            $total = 0.0;
            $lineItems = [];

            foreach ($cart->items as $cartItem) {
                /** @var Product|null $product */
                $product = Product::query()->lockForUpdate()->find($cartItem->product_id);

                if ($product === null || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => 'Uno de los productos del carrito ya no está disponible.',
                    ]);
                }

                if ($product->stock < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Stock insuficiente para {$product->name}. Disponibles: {$product->stock}.",
                    ]);
                }

                $unitPrice = (float) $cartItem->unit_price;
                $subtotal = round($unitPrice * $cartItem->quantity, 2);
                $total += $subtotal;

                $lineItems[] = [
                    'product' => $product,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $validated = $request->validated();

            $order = Order::create([
                'order_number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $user->id,
                'cart_id' => $cart->id,
                'total' => round($total, 2),
                'shipping_status' => Order::STATUS_PENDING,
                'shipping_name' => $validated['shipping_name'],
                'shipping_email' => $validated['shipping_email'],
                'shipping_phone' => $validated['shipping_phone'] ?? null,
                'shipping_address' => $validated['shipping_address'],
                'shipping_city' => $validated['shipping_city'],
                'shipping_postal_code' => $validated['shipping_postal_code'],
                'notes' => $validated['notes'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($lineItems as $line) {
                /** @var Product $product */
                $product = $line['product'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                ]);

                $product->decrement('stock', $line['quantity']);
            }

            $cart->update([
                'status' => Cart::STATUS_CONVERTED,
            ]);

            $user->forceFill([
                'phone' => $user->phone ?: ($validated['shipping_phone'] ?? null),
                'shipping_address' => $user->shipping_address ?: $validated['shipping_address'],
                'city' => $user->city ?: $validated['shipping_city'],
                'postal_code' => $user->postal_code ?: $validated['shipping_postal_code'],
            ])->save();

            return $order;
        });

        $order->load('items');

        foreach ($order->items as $item) {
            $analytics->track(Analytic::KEY_PRODUCT_PURCHASED, [
                'user_id' => $user->id,
                'product_id' => $item->product_id,
                'order_id' => $order->id,
                'request' => $request,
                'value' => $item->subtotal,
                'metadata' => [
                    'order_number' => $order->order_number,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ],
            ]);
        }

        $analytics->track(Analytic::KEY_ORDER_COMPLETED, [
            'user_id' => $user->id,
            'order_id' => $order->id,
            'request' => $request,
            'value' => $order->total,
            'metadata' => [
                'order_number' => $order->order_number,
                'items_count' => $order->items->sum('quantity'),
                'shipping_city' => $order->shipping_city,
            ],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Pedido {$order->order_number} realizado correctamente.",
        ]);

        return to_route('orders.show', $order);
    }

    public function show(Request $request, Order $order, AnalyticsTracker $analytics): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($order->user_id === $user->id, 403);

        $order->load('items.product');

        $analytics->track(Analytic::KEY_ORDER_VIEWED, [
            'user_id' => $user->id,
            'order_id' => $order->id,
            'request' => $request,
            'value' => $order->total,
            'metadata' => [
                'order_number' => $order->order_number,
                'shipping_status' => $order->shipping_status,
            ],
        ]);

        return Inertia::render('orders/Show', [
            'order' => $order,
            'statusLabels' => Order::shippingStatuses(),
        ]);
    }
}
