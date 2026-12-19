<?php

namespace App\Services;

use App\Exceptions\CommentDepthExceededException;
use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

class CommentService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function create(Task $task, User $author, array $data, int $maxDepth = 2): Comment
    {
        if (isset($data['parent_id'])) {
            $parent = Comment::find($data['parent_id']);
            if ($parent->depth() >= $maxDepth) {
                throw new CommentDepthExceededException;
            }
        }

        $comment = Comment::create([
            'task_id' => $task->id,
            'user_id' => $author->id,
            'parent_id' => $data['parent_id'] ?? null,
            'body' => $data['body'],
        ]);

        // TODO: event CommentAdded/CommentReplied

        return $comment;
    }

    public function delete(Comment $comment): void
    {
        $comment->delete();

        // TODO: event CommentDeleted
    }
}
