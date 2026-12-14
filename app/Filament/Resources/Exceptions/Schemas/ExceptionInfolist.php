<?php

namespace App\Filament\Resources\Exceptions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ExceptionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('exception_class')
                    ->label('Clase de excepción')
                    ->badge()
                    ->color('danger'),
                TextEntry::make('user.name')
                    ->label('Usuario')
                    ->placeholder('Invitado'),
                TextEntry::make('code')
                    ->label('Código')
                    ->placeholder('-'),
                TextEntry::make('resolved_at')
                    ->label('Resuelta el')
                    ->dateTime('d/m/Y H:i:s')
                    ->placeholder('Pendiente'),
                TextEntry::make('message')
                    ->label('Mensaje')
                    ->columnSpanFull(),
                TextEntry::make('file')
                    ->label('Archivo')
                    ->placeholder('-'),
                TextEntry::make('line')
                    ->label('Línea')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('method')
                    ->label('Método HTTP')
                    ->placeholder('-'),
                TextEntry::make('url')
                    ->label('URL')
                    ->placeholder('-'),
                TextEntry::make('ip_address')
                    ->label('IP')
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->label('Registrada el')
                    ->dateTime('d/m/Y H:i:s'),
                TextEntry::make('context')
                    ->label('Contexto')
                    ->formatStateUsing(fn (mixed $state): string => $state !== null ? (string) json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '-')
                    ->columnSpanFull(),
                TextEntry::make('trace')
                    ->label('Stack trace')
                    ->placeholder('-')
                    ->columnSpanFull(),
            ]);
    }
}
