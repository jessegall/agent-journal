<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use RuntimeException;

/**
 * A driver run refused what was asked of it.
 */
final class DriverRunRefused extends RuntimeException
{
    /**
     * Refuses to stop a run that has already ended.
     */
    public static function ended(string $runId): self
    {
        return new self("Driver run {$runId} has ended, so there is no turn to stop.");
    }
}
