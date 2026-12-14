<?php

namespace App\Filament\Resources\Analytics\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AnalyticForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name'),
                Select::make('product_id')
                    ->relationship('product', 'name'),
                Select::make('order_id')
                    ->relationship('order', 'id'),
                TextInput::make('session_id'),
                TextInput::make('value')
                    ->numeric(),
                Textarea::make('metadata')
                    ->columnSpanFull(),
                TextInput::make('ip_address'),
                Textarea::make('user_agent')
                    ->columnSpanFull(),
                TextInput::make('url')
                    ->url(),
            ]);
    }
}
