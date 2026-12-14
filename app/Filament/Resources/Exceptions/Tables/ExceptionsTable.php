<?php

namespace App\Filament\Resources\Exceptions\Tables;

use App\Models\Exception as ExceptionRecord;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExceptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('exception_class')
                    ->label('Excepción')
                    ->formatStateUsing(fn (string $state): string => class_basename($state))
                    ->tooltip(fn (ExceptionRecord $record): string => $record->exception_class)
                    ->badge()
                    ->color('danger')
                    ->searchable(),
                TextColumn::make('message')
                    ->label('Mensaje')
                    ->limit(65)
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Usuario')
                    ->placeholder('Invitado')
                    ->searchable(),
                TextColumn::make('method')
                    ->label('Método')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('url')
                    ->label('URL')
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('resolved_at')
                    ->label('Estado')
                    ->badge()
                    ->state(fn (ExceptionRecord $record): string => $record->resolved_at !== null ? 'Resuelta' : 'Pendiente')
                    ->color(fn (ExceptionRecord $record): string => $record->resolved_at !== null ? 'success' : 'warning')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('resolved_at')
                    ->label('Estado')
                    ->placeholder('Todas')
                    ->trueLabel('Resueltas')
                    ->falseLabel('Pendientes')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('resolved_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('resolved_at'),
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('resolve')
                    ->label('Marcar resuelta')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ExceptionRecord $record): bool => $record->resolved_at === null)
                    ->action(fn (ExceptionRecord $record) => $record->update(['resolved_at' => now()])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
