<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('order_number')
                    ->label('Nº Pedido')
                    ->disabled()
                    ->required(),
                Select::make('user_id')
                    ->label('Cliente')
                    ->relationship('user', 'name')
                    ->disabled()
                    ->required(),
                Select::make('shipping_status')
                    ->label('Estado de envío')
                    ->options(Order::shippingStatuses())
                    ->required(),
                TextInput::make('total')
                    ->label('Total (€)')
                    ->numeric()
                    ->disabled()
                    ->required(),
                TextInput::make('shipping_name')
                    ->label('Destinatario')
                    ->required(),
                TextInput::make('shipping_email')
                    ->label('Email')
                    ->email()
                    ->required(),
                TextInput::make('shipping_phone')
                    ->label('Teléfono')
                    ->tel(),
                TextInput::make('shipping_address')
                    ->label('Dirección')
                    ->required(),
                TextInput::make('shipping_city')
                    ->label('Ciudad')
                    ->required(),
                TextInput::make('shipping_postal_code')
                    ->label('Código postal')
                    ->required(),
                Textarea::make('notes')
                    ->label('Notas')
                    ->columnSpanFull(),
                DateTimePicker::make('placed_at')
                    ->label('Fecha pedido'),
                DateTimePicker::make('shipped_at')
                    ->label('Fecha envío'),
                DateTimePicker::make('delivered_at')
                    ->label('Fecha entrega'),
            ]);
    }
}
