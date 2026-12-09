<?php

namespace App\Exceptions;

class EmailAlreadyRegisteredException extends \RuntimeException
{
    public function __construct(public readonly string $email)
    {
        parent::__construct("Email {$email} is already registered");
    }
}
