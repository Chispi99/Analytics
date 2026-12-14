<?php

namespace App\Filament\Widgets;

use App\Models\Analytic;
use Filament\Widgets\ChartWidget;

class ProductFunnelChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Embudo completo de producto hasta la compra';

    protected ?string $description = 'Conteo de eventos por etapa del recorrido del producto';

    protected function getData(): array
    {
        $steps = [
            Analytic::KEY_PRODUCT_IMPRESSION => 'Impresiones',
            Analytic::KEY_PRODUCT_SEARCH => 'Búsquedas',
            Analytic::KEY_PRODUCT_VIEWED => 'Vistas',
            Analytic::KEY_CART_ITEM_ADDED => 'Al carrito',
            Analytic::KEY_CHECKOUT_STARTED => 'Checkout',
            Analytic::KEY_PRODUCT_PURCHASED => 'Comprados',
        ];

        $counts = Analytic::query()
            ->select('key')->selectRaw('COUNT(*) as total')
            ->whereIn('key', array_keys($steps))
            ->groupBy('key')
            ->pluck('total', 'key');

        $data = [];
        foreach (array_keys($steps) as $key) {
            $data[] = (int) ($counts[$key] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Eventos',
                    'data' => $data,
                    'backgroundColor' => [
                        'rgba(148, 163, 184, 0.7)',
                        'rgba(59, 130, 246, 0.7)',
                        'rgba(99, 102, 241, 0.7)',
                        'rgba(245, 158, 11, 0.75)',
                        'rgba(249, 115, 22, 0.75)',
                        'rgba(16, 185, 129, 0.85)',
                    ],
                ],
            ],
            'labels' => array_values($steps),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
