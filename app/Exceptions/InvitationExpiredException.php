<?php

namespace App\Exceptions;

use App\Models\Invitation;

class InvitationExpiredException extends \RuntimeException
{
    public function __construct(public readonly Invitation $invitation)
    {
        parent::__construct("Invitation for {$invitation->email} has expired");
    }
}
