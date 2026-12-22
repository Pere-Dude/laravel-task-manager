<?php

namespace App\Listeners;

use App\Events\TaskAssigned;
use App\Notifications\TaskAssignedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendTaskAssignedNotification implements ShouldQueue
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
    public function handle(TaskAssigned $event): void
    {
        $task = $event->task;
        if (! $task->assignee) {
            return;
        }

        if ($event->actor && $event->actor->id === $task->assignee_id) {
            return;
        }

        $task->assignee->notify(new TaskAssignedNotification($task, $event->actor));
    }
}
