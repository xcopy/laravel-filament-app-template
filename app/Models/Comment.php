<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Models\Contracts\Commentable;
use App\Models\Contracts\HasActivityLog;
use App\Observers\CommentObserver;
use App\Policies\CommentPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Jenishev\Laravel\Support\Eloquent\Casts\AsModelClass;
use Jenishev\Laravel\Support\Eloquent\Casts\AsTrimmedString;
use RyanChandler\Comments\Models\Comment as BaseComment;

/**
 * @property-read User $user
 * @property int|null $user_id
 * @property string $content
 * @property bool $is_system
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Fillable([
    'parent_id',
    'user_id',
    'commentable_type',
    'commentable_id',
    'content',
    'is_system',
])]
#[ObservedBy(CommentObserver::class)]
#[UsePolicy(CommentPolicy::class)]
class Comment extends BaseComment implements HasActivityLog
{
    use LogsActivity;

    protected function casts()
    {
        return [
            'parent_id' => 'integer',
            'user_id' => 'integer',
            'commentable_type' => AsModelClass::of(Commentable::class),
            'commentable_id' => 'integer',
            'content' => AsTrimmedString::class,
            'is_system' => 'boolean',
        ];
    }
}
