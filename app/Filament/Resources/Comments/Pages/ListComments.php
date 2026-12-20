<?php

namespace App\Filament\Resources\Comments\Pages;

use App\Filament\Pages\Resources\ListRecords;
use App\Filament\Resources\Comments\CommentResource;

class ListComments extends ListRecords
{
    protected static string $resource = CommentResource::class;
}
