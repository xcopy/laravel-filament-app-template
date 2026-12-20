<?php

namespace App\Filament\Resources\Comments\Pages;

use App\Filament\Pages\Resources\EditRecord;
use App\Filament\Resources\Comments\CommentResource;

class EditComment extends EditRecord
{
    protected static string $resource = CommentResource::class;
}
