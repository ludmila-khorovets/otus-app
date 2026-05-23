<?php

namespace App\Repositories;

use App\Interfaces\Repository\CommentRepositoryInterface;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CommentRepository implements CommentRepositoryInterface
{
   public function getCommentsUser(User $user): Collection
   {
       return $user->comments()->with('commentable')->get();
   }

   public function delete(Comment $comment): bool
   {
       return $comment->delete();
   }
}
