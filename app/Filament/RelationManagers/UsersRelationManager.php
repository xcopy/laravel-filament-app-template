<?php

namespace App\Filament\RelationManagers;

use App\Filament\Resources\Users\UserResource;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $relatedResource = UserResource::class;
}
