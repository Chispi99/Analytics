<?php

namespace App\Filament\Resources\Exceptions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ExceptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name'),
                TextInput::make('exception_class')
                    ->required(),
                Textarea::make('message')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('code'),
                TextInput::make('file'),
                TextInput::make('line')
                    ->numeric(),
                Textarea::make('trace')
                    ->columnSpanFull(),
                TextInput::make('url')
                    ->url(),
                TextInput::make('method'),
                TextInput::make('ip_address'),
                Textarea::make('context')
                    ->columnSpanFull(),
                DateTimePicker::make('resolved_at'),
            ]);
    }
}
