<?php

namespace App\Exceptions;

use App\Models\Task;

class TaskStatusIsFinalException extends \RuntimeException
{
    public function __construct(public readonly Task $task)
    {
        parent::__construct("Task #{$task->id} has final status and cannot be changed");
    }
}
