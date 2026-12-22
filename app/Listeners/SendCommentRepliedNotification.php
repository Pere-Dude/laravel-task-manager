<?php

namespace App\Listeners;

use App\Events\CommentReplied;
use App\Notifications\CommentRepliedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendCommentRepliedNotification implements ShouldQueue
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
    public function handle(CommentReplied $event): void
    {
        $parentAuthor = $event->parentComment->user;

        if ($parentAuthor->id === $event->comment->user_id) {
            return;
        }

        $parentAuthor->notify(new CommentRepliedNotification(
            $event->comment,
            $event->parentComment,
        ));
    }
}
