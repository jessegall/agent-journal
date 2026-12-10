<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A turn was handed to a kept driver generation that is not the session's ready one.
 *
 * @deprecated
 */
final class DriverNotReady extends RuntimeException implements CommandRefusal
{
    public static function for(string $sessionId, string $generation): self
    {
        return new self("The kept driver of session {$sessionId} is not ready in generation {$generation} to take a turn.");
    }
}
