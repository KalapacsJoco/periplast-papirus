<?php

namespace App\Filament\Resources\Colors\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ColorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required(),
                TextInput::make('code')->required()->unique(ignoreRecord: true),
                Toggle::make('is_active')->default(true)->required(),
                Toggle::make('in_barrel')->label('Hordóban')->default(false),
                Textarea::make('description')->columnSpanFull(),
                TextInput::make('place'),
            ]);
    }
}
