<?php

namespace App\Filament\Tables\Columns;

use App\States\State;
use Filament\Tables\Columns\TextColumn;

class StateColumn extends TextColumn
{
    public static function getDefaultName(): ?string
    {
        return 'state';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('State'))
            ->badge()
            ->sortable()
            ->formatStateUsing(fn (State $state) => $state->label())
            ->color(fn (State $state) => $state->color());
    }
}
