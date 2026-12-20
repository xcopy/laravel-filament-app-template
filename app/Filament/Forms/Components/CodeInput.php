<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;

class CodeInput extends TextInput
{
    public static function getDefaultName(): ?string
    {
        return 'code';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Code'))
            ->live(true)
            ->afterStateUpdated(function (Set $set, $state) {
                $set('code', str($state ?? '')->trim()->upper()->value());
            })
            ->required()
            ->maxLength(10)
            ->alphaDash();
    }
}
