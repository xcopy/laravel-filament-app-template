<?php

namespace App\Filament\RelationManagers;

use App\Filament\Resources\Activities\ActivityResource;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $relatedResource = ActivityResource::class;
}
