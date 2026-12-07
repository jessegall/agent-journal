<?php

declare(strict_types=1);

namespace App\Sessions\Exceptions;

use RuntimeException;

final class SessionDriverBusy extends RuntimeException
{
    public static function forSession(string $id): self
    {
        return new self("Session {$id} already has driver work in progress.");
    }
}
