<?php

namespace App\Filament\Resources\Users;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\RelationManagers\MediaRelationManager;
use App\Filament\Resources\Resource;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\User;
use BackedEnum;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Eloquent\Builder;

// __('User')
// __('Users')
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = 'carbon-user-multiple';

    public static function getNavigationGroup(): string
    {
        return __('Administration');
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['last_name', 'first_name'];
    }

    public static function getRelations(): array
    {
        return [
            MediaRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'view' => ViewUser::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! user()->isSuperAdmin()) {
            $query->whereDoesntHave(
                'roles',
                fn ($q) => $q->where('name', Utils::getSuperAdminName())
            );
        }

        return $query;
    }
}
