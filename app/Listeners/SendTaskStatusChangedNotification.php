<?php

namespace App\Listeners;

use App\Events\TaskStatusChanged;
use App\Notifications\TaskStatusChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendTaskStatusChangedNotification implements ShouldQueue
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
    public function handle(TaskStatusChanged $event): void
    {
        $task = $event->task;
        $recipients = collect([$task->author, $task->assignee])
            ->merge($task->observers)
            ->filter(fn ($user) => $user && $user->id !== $event->actor->id)
            ->unique('id');

        foreach ($recipients as $recipient) {
            $recipient->notify(new TaskStatusChangedNotification(
                $task,
                $event->oldStatus,
                $event->newStatus,
                $event->actor,
            ));
        }
    }
}
