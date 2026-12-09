<?php

namespace App\Exceptions;

use App\Models\Invitation;

class InvitationAlreadyAcceptedException extends \RuntimeException
{
    public function __construct(public readonly Invitation $invitation)
    {
        parent::__construct("Invitation for {$invitation->email} has already been accepted");
    }
}
