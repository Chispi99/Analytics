<?php

namespace App\Filament\Resources\Analytics;

use App\Filament\Resources\Analytics\Pages\ListAnalytics;
use App\Filament\Resources\Analytics\Pages\ViewAnalytic;
use App\Filament\Resources\Analytics\Schemas\AnalyticForm;
use App\Filament\Resources\Analytics\Schemas\AnalyticInfolist;
use App\Filament\Resources\Analytics\Tables\AnalyticsTable;
use App\Models\Analytic;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AnalyticResource extends Resource
{
    protected static ?string $model = Analytic::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Analíticas';

    protected static ?string $navigationLabel = 'Eventos analíticos';

    protected static ?string $modelLabel = 'Analítica';

    protected static ?string $pluralModelLabel = 'Analíticas';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return AnalyticForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AnalyticInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AnalyticsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnalytics::route('/'),
            'view' => ViewAnalytic::route('/{record}'),
        ];
    }
}
