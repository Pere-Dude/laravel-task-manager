<?php

namespace App\Listeners;

use App\Events\CommentAdded;
use App\Notifications\CommentAddedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendCommentAddedNotification implements ShouldQueue
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(CommentAdded $event): void
    {
        $comment = $event->comment;
        $task = $comment->task;

        $recipients = collect([$task->author, $task->assignee])
            ->merge($task->observers)
            ->filter(fn ($user) => $user && $user->id !== $comment->user_id)
            ->unique('id');

        foreach ($recipients as $recipient) {
            $recipient->notify(new CommentAddedNotification($comment));
        }
    }
}
