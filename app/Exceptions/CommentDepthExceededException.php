<?php

namespace App\Exceptions;

use RuntimeException;

class CommentDepthExceededException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Maximum comment depth (3 levels) exceeded');
    }
}
