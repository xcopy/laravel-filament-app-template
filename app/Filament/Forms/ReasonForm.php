<?php

namespace App\Filament\Forms;

use Jenishev\Filament\Forms\Components\DescriptionTextarea;

class ReasonForm
{
    public static function make(): array
    {
        return [
            DescriptionTextarea::make('reason')
                ->label(__('Reason'))
                ->maxLength(100)
                ->helperText(__('Maximum length is :length characters.', ['length' => 100]))
                ->required(),
        ];
    }
}
