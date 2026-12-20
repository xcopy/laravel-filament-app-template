<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\DatePicker;

class DateAndReasonForm
{
    public static function make(): array
    {
        return [
            DatePicker::make('date')
                ->label(__('Date'))
                ->required()
                ->default(localToday())
                ->maxDate(localToday()),
            ...ReasonForm::make(),
        ];
    }
}
