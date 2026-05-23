<?php

namespace App\Interfaces\Repository;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface CommentRepositoryInterface
{
    public function getCommentsUser(User $user): Collection;

    public function delete(Comment $comment): bool;
}
