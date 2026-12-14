<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Correo electrónico')
                    ->email()
                    ->unique(ignoreRecord: true)
                    ->required(),
                DateTimePicker::make('email_verified_at'),
                TextInput::make('password')
                    ->password()
                    ->afterStateHydrated(fn (TextInput $component) => $component->state(null))
                    ->saved(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
                DateTimePicker::make('two_factor_confirmed_at'),
                Toggle::make('is_admin')
                    ->required(),
                TextInput::make('phone')
                    ->tel(),
                TextInput::make('shipping_address'),
                TextInput::make('city'),
                TextInput::make('postal_code'),
            ]);
    }
}
