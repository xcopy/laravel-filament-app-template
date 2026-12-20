<?php

namespace App\Models\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use RyanChandler\Comments\Contracts\IsComment;

interface Commentable
{
    public function comments(): MorphMany;

    public function comment(string $content, ?Model $user = null, ?IsComment $parent = null): IsComment;

    public function getCommentableSubject(): string;

    public function getCommentableUrl(): string;
}
