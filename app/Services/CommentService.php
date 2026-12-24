<?php

namespace App\Services;

use App\Events\CommentAdded;
use App\Events\CommentReplied;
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

    public function create(Task $task, User $author, array $data, ?int $maxDepth = null): Comment
    {
        $maxDepth = $maxDepth ?? config('comments.max_depth', 2);
        $parent = null;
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

        event(new CommentAdded($comment));

        if ($parent) {
            event(new CommentReplied($comment, $parent));
        }

        activity()
            ->causedBy($author)
            ->performedOn($comment)
            ->event('created')
            ->withProperties(['task_id' => $task->id])
            ->log('Comment added');

        return $comment;
    }

    public function delete(Comment $comment, User $actor): void
    {
        $comment->delete();

        activity()
            ->causedBy($actor)
            ->performedOn($comment)
            ->event('deleted')
            ->log('Comment deleted');
    }
}
