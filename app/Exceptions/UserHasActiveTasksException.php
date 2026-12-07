<?php

namespace App\Exceptions;

use App\Models\User;

class UserHasActiveTasksException extends \RuntimeException
{
    public function __construct(public readonly User $target)
    {
        parent::__construct("User {$target->email} has active tasks and cannot become observer");
    }
}
