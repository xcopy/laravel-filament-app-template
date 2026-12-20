<?php

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\TextColumn;

class RolesColumn extends TextColumn
{
    public static function getDefaultName(): ?string
    {
        return 'roles.name';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Roles'))
            ->state(
                fn ($record) => $record->roles
                    ->sortBy('name')
                    ->pluck('name')
                    ->all()
            )
            ->badge()
            ->color('stone')
            ->wrap();
    }
}
