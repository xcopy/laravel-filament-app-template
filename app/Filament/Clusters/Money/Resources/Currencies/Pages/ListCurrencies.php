<?php

namespace App\Filament\Clusters\Money\Resources\Currencies\Pages;

use App\Filament\Clusters\Money\Resources\Currencies\CurrencyResource;
use App\Filament\Pages\Resources\ListRecords;

class ListCurrencies extends ListRecords
{
    protected static string $resource = CurrencyResource::class;
}
