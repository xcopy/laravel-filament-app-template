<?php

namespace App\Filament\Forms\Components;

use App\Models\Country;
use Filament\Forms\Components\Select;

class CountrySelect extends Select
{
    public static function getDefaultName(): ?string
    {
        return 'country_id';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Country'))
            ->options(Country::query()->pluck('name', 'id'));
    }
}
