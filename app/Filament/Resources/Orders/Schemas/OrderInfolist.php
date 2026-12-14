<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('order_number')
                    ->label('Nº Pedido'),
                TextEntry::make('user.name')
                    ->label('Cliente'),
                TextEntry::make('shipping_status')
                    ->label('Estado de envío')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Order::shippingStatuses()[$state] ?? $state),
                TextEntry::make('total')
                    ->label('Total')
                    ->money('EUR'),
                TextEntry::make('shipping_name')
                    ->label('Destinatario'),
                TextEntry::make('shipping_email')
                    ->label('Email'),
                TextEntry::make('shipping_address')
                    ->label('Dirección'),
                TextEntry::make('shipping_city')
                    ->label('Ciudad'),
                TextEntry::make('shipping_postal_code')
                    ->label('Código postal'),
                TextEntry::make('placed_at')
                    ->label('Fecha pedido')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
                RepeatableEntry::make('items')
                    ->label('Productos comprados')
                    ->schema([
                        TextEntry::make('product_name')
                            ->label('Producto'),
                        TextEntry::make('quantity')
                            ->label('Cantidad'),
                        TextEntry::make('unit_price')
                            ->label('Precio unitario')
                            ->money('EUR'),
                        TextEntry::make('subtotal')
                            ->label('Subtotal')
                            ->money('EUR'),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),
            ]);
    }
}
