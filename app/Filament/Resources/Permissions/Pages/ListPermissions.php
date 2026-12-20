<?php

namespace App\Filament\Resources\Permissions\Pages;

use App\Filament\Pages\Resources\ListRecords;
use App\Filament\Resources\Permissions\PermissionResource;

class ListPermissions extends ListRecords
{
    protected static string $resource = PermissionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
