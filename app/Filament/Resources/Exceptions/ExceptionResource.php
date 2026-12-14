<?php

namespace App\Filament\Resources\Exceptions;

use App\Filament\Resources\Exceptions\Pages\ListExceptions;
use App\Filament\Resources\Exceptions\Pages\ViewException;
use App\Filament\Resources\Exceptions\Schemas\ExceptionForm;
use App\Filament\Resources\Exceptions\Schemas\ExceptionInfolist;
use App\Filament\Resources\Exceptions\Tables\ExceptionsTable;
use App\Models\Exception as ExceptionRecord;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ExceptionResource extends Resource
{
    protected static ?string $model = ExceptionRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Analíticas';

    protected static ?string $navigationLabel = 'Excepciones / Errores';

    protected static ?string $modelLabel = 'Excepción';

    protected static ?string $pluralModelLabel = 'Excepciones';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = ExceptionRecord::query()->whereNull('resolved_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return ExceptionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ExceptionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExceptionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExceptions::route('/'),
            'view' => ViewException::route('/{record}'),
        ];
    }
}
