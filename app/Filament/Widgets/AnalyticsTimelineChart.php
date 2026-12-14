<?php

namespace App\Filament\Widgets;

use App\Models\Analytic;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class AnalyticsTimelineChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Evolución diaria (últimos 14 días)';

    protected ?string $description = 'Comparativa de vistas, añadidos al carrito y compras';

    protected function getData(): array
    {
        $days = collect(range(13, 0))
            ->map(fn (int $daysAgo): CarbonImmutable => now()->subDays($daysAgo)->startOfDay());

        $start = $days->first();

        $events = Analytic::query()
            ->whereIn('key', [
                Analytic::KEY_PRODUCT_VIEWED,
                Analytic::KEY_CART_ITEM_ADDED,
                Analytic::KEY_PRODUCT_PURCHASED,
            ])
            ->where('created_at', '>=', $start)
            ->get(['key', 'created_at']);

        $grouped = [];
        foreach ($events as $event) {
            $day = $event->created_at?->format('Y-m-d');
            if ($day !== null) {
                $grouped[$event->key][$day] = ($grouped[$event->key][$day] ?? 0) + 1;
            }
        }

        $labels = $days->map(fn (CarbonImmutable $day): string => $day->format('d/m'))->all();

        $series = fn (string $key): array => $days
            ->map(fn (CarbonImmutable $day): int => (int) ($grouped[$key][$day->format('Y-m-d')] ?? 0))
            ->all();

        return [
            'datasets' => [
                [
                    'label' => 'Vistas de producto',
                    'data' => $series(Analytic::KEY_PRODUCT_VIEWED),
                    'borderColor' => '#6366f1',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.15)',
                ],
                [
                    'label' => 'Añadidos al carrito',
                    'data' => $series(Analytic::KEY_CART_ITEM_ADDED),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                ],
                [
                    'label' => 'Productos comprados',
                    'data' => $series(Analytic::KEY_PRODUCT_PURCHASED),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
