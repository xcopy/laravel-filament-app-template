<?php

namespace App\Listeners;

use App\Events\CommentCreated;
use App\Models\Contracts\Blameable;
use App\Models\Contracts\Commentable;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\InteractsWithQueue;

class NotifyCommentableWatchers implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(CommentCreated $event): void
    {
        $comment = $event->comment;

        /** @var (Model&Commentable)|null $commentable */
        $commentable = $comment->commentable()
            ->withoutGlobalScopes()
            ->first();

        if (! $commentable instanceof Commentable) {
            return;
        }

        $userIds = $commentable
            ->comments()
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        if ($commentable instanceof Blameable) {
            $creatorId = $commentable->getAttribute('created_by');

            if ($creatorId !== null) {
                $userIds->push($creatorId);
            }
        }

        $recipientIds = $userIds
            ->unique()
            ->reject(fn ($id) => $id === $comment->user_id);

        if ($recipientIds->isEmpty()) {
            return;
        }

        $recipients = User::query()
            ->withoutGlobalScopes()
            ->whereIn('id', $recipientIds)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $body = __(':user added a new comment to ":model &rsaquo; :subject"', [
            'user' => $comment->user->display_label,
            'model' => __(str(class_basename($commentable))
                ->plural()
                ->headline()
                ->toString()),
            'subject' => $commentable->getCommentableSubject(),
        ]);

        $preview = str(strip_tags((string) $comment->content))
            ->squish()
            ->limit()
            ->toString();

        if ($preview !== '') {
            $body .= '<blockquote>' . e($preview) . '</blockquote>';
        }

        Notification::make()
            ->title(__('New comment'))
            ->body($body)
            ->actions([
                Action::make('view')
                    ->label(__('View'))
                    ->button()
                    ->markAsRead()
                    ->url($commentable->getCommentableUrl() . '?relation=comments'),
            ])
            ->sendToDatabase($recipients);
    }
}
