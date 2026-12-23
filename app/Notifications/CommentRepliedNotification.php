<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CommentRepliedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public readonly Comment $comment,
        public readonly Comment $parentComment,
    ) {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $comment = $this->comment;
        $task = $comment->task;
        $maxDepth = config('comments.max_depth', 2);

        $url = $comment->depth() <= $maxDepth
            ? route('tasks.show', $task).'#comment-'.$comment->id
            : route('comments.thread', $comment->root()).'#comment-'.$comment->id;

        return [
            'task_id' => $this->comment->task->id,
            'task_title' => $this->comment->task->title,
            'comment_id' => $this->comment->id,
            'comment_body' => str($this->comment->body)->limit(100)->toString(),
            'parent_comment_id' => $this->parentComment->id,
            'actor_name' => $this->comment->user->name,
            'url' => $url,
        ];
    }
}
