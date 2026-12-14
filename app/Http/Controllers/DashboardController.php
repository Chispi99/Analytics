<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $recentOrders = $user->orders()
            ->with('items')
            ->latest('placed_at')
            ->latest()
            ->limit(5)
            ->get();

        $featuredProducts = Product::query()
            ->with('category')
            ->active()
            ->inStock()
            ->orderByDesc('is_featured')
            ->latest()
            ->limit(4)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => [
                'orders_count' => $user->orders()->count(),
                'total_spent' => (float) $user->orders()->sum('total'),
                'pending_orders' => $user->orders()
                    ->whereIn('shipping_status', [Order::STATUS_PENDING, Order::STATUS_PROCESSING, Order::STATUS_SHIPPED])
                    ->count(),
            ],
            'recentOrders' => $recentOrders,
            'featuredProducts' => $featuredProducts,
            'statusLabels' => Order::shippingStatuses(),
        ]);
    }
}
