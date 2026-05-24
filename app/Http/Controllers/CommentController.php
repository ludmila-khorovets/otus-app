<?php

namespace App\Http\Controllers;

use App\Interfaces\Repository\CommentRepositoryInterface;
use App\Models\Comment;
use Illuminate\Support\Facades\Gate;

readonly class CommentController
{
    public function __construct(
        private CommentRepositoryInterface $commentRepository
    )
    {
    }

    public function destroy(Comment $comment)
    {

        Gate::authorize('delete', $comment);

        if (!$this->commentRepository->delete($comment)) {
            return back()->with('error', 'Ошибка при удалении комментария.');
        }

        return back()->with('success', 'Комментарий успешно удален.');
    }
}
