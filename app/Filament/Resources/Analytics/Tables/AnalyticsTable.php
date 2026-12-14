<?php

namespace App\Filament\Resources\Analytics\Tables;

use App\Models\Analytic;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AnalyticsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('key')
                    ->label('Key')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Analytic::keyLabels()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Analytic::KEY_PRODUCT_PURCHASED, Analytic::KEY_ORDER_COMPLETED => 'success',
                        Analytic::KEY_CART_ITEM_ADDED, Analytic::KEY_CHECKOUT_STARTED => 'warning',
                        Analytic::KEY_EXCEPTION_OCCURRED, Analytic::KEY_CART_ITEM_REMOVED => 'danger',
                        Analytic::KEY_PRODUCT_VIEWED, Analytic::KEY_PRODUCT_SEARCH => 'info',
                        default => 'gray',
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Producto')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Usuario')
                    ->placeholder('Invitado')
                    ->searchable(),
                TextColumn::make('order.order_number')
                    ->label('Pedido')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('value')
                    ->label('Valor')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('key')
                    ->label('Tipo de evento (Key)')
                    ->options(Analytic::keyLabels())
                    ->multiple(),
                SelectFilter::make('product_id')
                    ->label('Producto')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
