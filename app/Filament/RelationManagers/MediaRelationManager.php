<?php

namespace App\Filament\RelationManagers;

use App\Filament\Resources\Media\MediaResource;

class MediaRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    protected static ?string $relatedResource = MediaResource::class;
}
