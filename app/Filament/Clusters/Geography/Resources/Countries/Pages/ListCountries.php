<?php

namespace App\Filament\Clusters\Geography\Resources\Countries\Pages;

use App\Filament\Clusters\Geography\Resources\Countries\CountryResource;
use App\Filament\Pages\Resources\ListRecords;

class ListCountries extends ListRecords
{
    protected static string $resource = CountryResource::class;
}
