<?php

namespace App\Filament\RelationManagers;

use App\Filament\Resources\Comments\CommentResource;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    protected static ?string $relatedResource = CommentResource::class;
}
