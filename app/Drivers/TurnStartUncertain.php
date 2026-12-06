<?php

declare(strict_types=1);

namespace App\Drivers;

use RuntimeException;
use Throwable;

final class TurnStartUncertain extends RuntimeException
{
    public static function forTurn(string $turnId, string $reason, Throwable|null $cause = null): self
    {
        return new self("Turn {$turnId} needs observation: {$reason}.", previous: $cause);
    }
}
