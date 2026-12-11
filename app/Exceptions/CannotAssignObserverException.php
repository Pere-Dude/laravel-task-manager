<?php

namespace App\Exceptions;

class CannotAssignObserverException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Cannot assign observer as assignee');
    }
}
