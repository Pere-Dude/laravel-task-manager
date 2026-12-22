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
        return [
            'task_id' => $this->comment->task->id,
            'task_title' => $this->comment->task->title,
            'comment_id' => $this->comment->id,
            'comment_body' => str($this->comment->body)->limit(100)->toString(),
            'parent_comment_id' => $this->parentComment->id,
            'actor_name' => $this->comment->user->name,
            'url' => route('tasks.show', $this->comment->task).'#comment-'.$this->comment->id,
        ];
    }
}
