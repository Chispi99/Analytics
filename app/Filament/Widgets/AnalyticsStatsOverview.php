<?php

namespace App\Filament\Widgets;

use App\Models\Analytic;
use App\Models\Cart;
use App\Models\Exception as ExceptionRecord;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AnalyticsStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalRevenue = (float) Order::query()
            ->where('shipping_status', '!=', Order::STATUS_CANCELLED)
            ->sum('total');

        $ordersCount = Order::query()->count();
        $productViews = Analytic::query()->where('key', Analytic::KEY_PRODUCT_VIEWED)->count();
        $cartAdds = Analytic::query()->where('key', Analytic::KEY_CART_ITEM_ADDED)->count();
        $purchases = Analytic::query()->where('key', Analytic::KEY_PRODUCT_PURCHASED)->count();
        $conversionRate = $productViews > 0 ? round(($purchases / $productViews) * 100, 1) : 0.0;
        $activeCarts = Cart::query()->where('status', Cart::STATUS_ACTIVE)->has('items')->count();
        $unresolvedExceptions = ExceptionRecord::query()->whereNull('resolved_at')->count();

        return [
            Stat::make('Ingresos totales', number_format($totalRevenue, 2, ',', '.').' €')
                ->description("{$ordersCount} pedido(s) registrados")
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('success'),

            Stat::make('Conversión vista → compra', "{$conversionRate}%")
                ->description("{$purchases} compras de {$productViews} vistas ({$cartAdds} al carrito)")
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color($conversionRate >= 5 ? 'success' : 'warning'),

            Stat::make('Eventos y carritos activos', number_format(Analytic::query()->count()))
                ->description("{$activeCarts} carrito(s) activos con productos")
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('info'),

            Stat::make('Excepciones pendientes', (string) $unresolvedExceptions)
                ->description($unresolvedExceptions > 0 ? 'Requieren revisión en Excepciones' : 'Sin errores sin resolver')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($unresolvedExceptions > 0 ? 'danger' : 'success'),
        ];
    }
}
