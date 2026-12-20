<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CommentPolicy extends Policy
{
    public function update(User $user, Model $model): bool
    {
        return $this->canManage($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        /** @var Comment $model */
        return $this->canManage($user, $model)
            && ! $model->is_system;
    }

    protected function getCreator(Model $model): ?User
    {
        /** @var Comment $model */
        return $model->user;
    }
}
