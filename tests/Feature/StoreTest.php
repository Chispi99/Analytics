<?php

use App\Filament\Widgets\AnalyticsTimelineChart;
use App\Filament\Widgets\ProductConversionTableWidget;
use App\Filament\Widgets\ProductFunnelChart;
use App\Models\Analytic;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

test('a customer can find a product and place a tracked order', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['brand' => 'Aether', 'price' => 28, 'stock' => 4]);
    Product::factory()->create(['brand' => 'Otra marca']);
    $this->actingAs($customer);

    $this->get(route('products.index', ['brand' => 'Aether']))->assertInertia(fn (Assert $page) => $page
        ->component('products/Index')->has('products.data', 1)->where('products.data.0.id', $product->id));
    $this->get(route('products.show', $product->slug))->assertOk();
    $this->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])->assertSessionHasNoErrors();
    $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page
        ->component('cart/Index')->where('cart.total_items', 2)->where('cart.total', 56));
    $this->get(route('checkout.create'))->assertOk();
    $product->update(['price' => 35]);

    $shipping = [
        'shipping_name' => $customer->name, 'shipping_email' => $customer->email,
        'shipping_address' => 'Calle Mayor 10', 'shipping_city' => 'Madrid', 'shipping_postal_code' => '28001',
    ];
    $response = $this->post(route('orders.store'), $shipping);
    $order = Order::sole();
    $response->assertRedirect(route('orders.show', $order));
    $this->get(route('orders.show', $order))->assertOk();
    $this->get(route('orders.index'))->assertOk();
    $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'quantity' => 2, 'subtotal' => 56]);
    $this->assertDatabaseHas('carts', ['id' => $order->cart_id, 'status' => Cart::STATUS_CONVERTED]);
    $this->post(route('orders.store'), $shipping)->assertSessionHasErrors('cart');
    expect($product->fresh()->stock)->toBe(2)->and(Order::count())->toBe(1);

    foreach ([Analytic::KEY_PRODUCT_IMPRESSION, Analytic::KEY_PRODUCT_VIEWED, Analytic::KEY_CART_ITEM_ADDED, Analytic::KEY_CHECKOUT_STARTED, Analytic::KEY_PRODUCT_PURCHASED] as $key) {
        $this->assertDatabaseHas('analytics', ['key' => $key, 'product_id' => $product->id, 'user_id' => $customer->id]);
    }
    $this->assertDatabaseHas('analytics', ['key' => Analytic::KEY_PRODUCT_SEARCH, 'user_id' => $customer->id]);
    $this->assertDatabaseHas('analytics', ['key' => Analytic::KEY_ORDER_COMPLETED, 'order_id' => $order->id]);

    $order->update(['shipping_status' => Order::STATUS_SHIPPED]);
    $this->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('order.shipping_status', 'shipped'));
    $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertForbidden();
});

test('administrators can inspect product analytics and recorded errors', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $product = Product::factory()->create();
    $this->get(route('products.show', $product->slug))->assertOk();
    report(new RuntimeException('Fallo de prueba del catálogo'));
    $this->assertDatabaseHas('exceptions', ['message' => 'Fallo de prueba del catálogo']);
    $this->assertDatabaseHas('analytics', ['key' => Analytic::KEY_EXCEPTION_OCCURRED]);
    $this->get('/admin')->assertOk();
    $this->get('/admin/analytics')->assertOk();
    $this->get('/admin/exceptions')->assertOk();
    Livewire::withoutLazyLoading()->test(AnalyticsTimelineChart::class)->assertOk();
    Livewire::withoutLazyLoading()->test(ProductFunnelChart::class)->assertOk();
    Livewire::withoutLazyLoading()->test(ProductConversionTableWidget::class)->assertSee($product->name);
});
