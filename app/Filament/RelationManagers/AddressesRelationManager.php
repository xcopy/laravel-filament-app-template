<?php

namespace App\Filament\RelationManagers;

use App\Filament\Resources\Addresses\AddressResource;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    protected static ?string $relatedResource = AddressResource::class;
}
