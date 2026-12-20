<?php

namespace App\Filament\Resources\Permissions;

use App\Filament\Resources\Permissions\Pages\ListPermissions;
use App\Filament\Resources\Resource;
use App\Models\Permission;
use BackedEnum;

// __('Permission')
// __('Permissions')
class PermissionResource extends Resource
{
    protected static ?string $model = Permission::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = 'carbon-list-checked';

    public static function getNavigationGroup(): string
    {
        return __('Administration');
    }

    public static function canGloballySearch(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPermissions::route('/'),
        ];
    }
}
