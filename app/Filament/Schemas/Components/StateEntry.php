<?php

namespace App\Filament\Schemas\Components;

use App\States\State;
use Filament\Infolists\Components\TextEntry;

class StateEntry extends TextEntry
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
            ->formatStateUsing(fn (State $state) => $state->label())
            ->color(fn (State $state) => $state->color());
    }
}
