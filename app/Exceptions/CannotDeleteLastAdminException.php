<?php

namespace App\Exceptions;

use App\Models\User;

class CannotDeleteLastAdminException extends \RuntimeException
{
    public function __construct(public readonly User $target)
    {
        parent::__construct("User {$target->email} is last admin and cannot be deleted.");
    }
}
