<?php

namespace App\Filament\Resources\Comments;

use App\Filament\Resources\Resource;
use App\Models\Comment;

// __('Comment')
// __('Comments')
class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $hasPages = false;
}
