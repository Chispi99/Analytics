<?php

namespace App\Filament\Widgets;

use App\Models\Analytic;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ProductConversionTableWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Analíticas del embudo por producto')
            ->query(
                Product::query()
                    ->with('category')
                    ->withCount([
                        'analytics as impressions_count' => fn (Builder $query) => $query->where('key', Analytic::KEY_PRODUCT_IMPRESSION),
                        'analytics as views_count' => fn (Builder $query) => $query->where('key', Analytic::KEY_PRODUCT_VIEWED),
                        'analytics as cart_adds_count' => fn (Builder $query) => $query->where('key', Analytic::KEY_CART_ITEM_ADDED),
                        'analytics as checkouts_count' => fn (Builder $query) => $query->where('key', Analytic::KEY_CHECKOUT_STARTED),
                        'analytics as purchases_count' => fn (Builder $query) => $query->where('key', Analytic::KEY_PRODUCT_PURCHASED),
                    ])
                    ->orderByDesc('purchases_count')
                    ->orderByDesc('views_count'),
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Producto')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('category.name')
                    ->label('Categoría')
                    ->badge(),
                TextColumn::make('price')
                    ->label('Precio')
                    ->money('EUR')
                    ->sortable(),
                TextColumn::make('impressions_count')
                    ->label('Impresiones')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('views_count')
                    ->label('Vistas')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('cart_adds_count')
                    ->label('Al carrito')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('checkouts_count')
                    ->label('Checkout')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('purchases_count')
                    ->label('Comprados')
                    ->numeric()
                    ->sortable()
                    ->color('success'),
                TextColumn::make('conversion_rate')
                    ->label('Conversión')
                    ->state(function (Product $record): string {
                        $views = (int) $record->getAttribute('views_count');
                        $purchases = (int) $record->getAttribute('purchases_count');

                        if ($views <= 0) {
                            return '0%';
                        }

                        return round(($purchases / $views) * 100, 1).'%';
                    })
                    ->badge()
                    ->color(function (Product $record): string {
                        $views = (int) $record->getAttribute('views_count');
                        $purchases = (int) $record->getAttribute('purchases_count');
                        $rate = $views > 0 ? ($purchases / $views) * 100 : 0;

                        return $rate >= 10 ? 'success' : ($rate > 0 ? 'warning' : 'gray');
                    }),
            ])
            ->defaultPaginationPageOption(10);
    }
}
