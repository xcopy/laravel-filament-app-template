<?php

namespace App\Observers;

use App\Events\CommentCreated;
use App\Models\Comment;
use Illuminate\Database\Eloquent\Model;

class CommentObserver
{
    public function saving(Comment $comment): void
    {
        $comment->content = strip_tags($comment->content);
    }

    public function creating(Comment $comment): void
    {
        $comment->user()->associate(user());
    }

    public function created(Comment $comment): void
    {
        $this->logActivity($comment, __FUNCTION__);

        if (! $comment->is_system) {
            event(new CommentCreated($comment));
        }
    }

    public function deleted(Comment $comment): void
    {
        $this->logActivity($comment, __FUNCTION__);
    }

    private function logActivity(Comment $comment, string $event): void
    {
        $commentable = $comment->commentable()
            ->withoutGlobalScopes()
            ->first();

        if (! $commentable instanceof Model) {
            return;
        }

        activity()
            ->performedOn($commentable)
            ->causedBy($comment->user)
            ->event("comment.$event")
            ->log(__(':event a comment ":comment"', [
                'event' => __($event),
                'comment' => str($comment->content)->limit()->value(),
            ]));
    }
}
