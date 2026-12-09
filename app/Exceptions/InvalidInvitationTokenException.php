<?php

namespace App\Exceptions;

class InvalidInvitationTokenException extends \RuntimeException
{
    public function __construct(public readonly string $token)
    {
        parent::__construct('Invalid or unknown invitation token');
    }
}
