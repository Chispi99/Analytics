<?php

namespace App\Filament\Resources\Analytics\Schemas;

use App\Models\Analytic;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AnalyticInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('key')
                    ->label('Key')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => (Analytic::keyLabels()[$state] ?? $state)." ({$state})"),
                TextEntry::make('user.name')
                    ->label('Usuario')
                    ->placeholder('Invitado'),
                TextEntry::make('product.name')
                    ->label('Producto')
                    ->placeholder('-'),
                TextEntry::make('order.order_number')
                    ->label('Pedido')
                    ->placeholder('-'),
                TextEntry::make('session_id')
                    ->label('Sesión')
                    ->placeholder('-'),
                TextEntry::make('value')
                    ->label('Valor')
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('-'),
                TextEntry::make('metadata')
                    ->label('Metadatos')
                    ->state(fn (Analytic $record): ?string => $record->metadata === null ? null : json_encode($record->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('ip_address')
                    ->label('IP')
                    ->placeholder('-'),
                TextEntry::make('url')
                    ->label('URL')
                    ->placeholder('-'),
                TextEntry::make('user_agent')
                    ->label('User Agent')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->label('Registrado el')
                    ->dateTime('d/m/Y H:i:s'),
            ]);
    }
}
