<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use RuntimeException;

/**
 * A delegated job that already ended is asked to end again: its first outcome stands.
 */
final class SubagentJobClosed extends RuntimeException
{
    public static function forJob(string $jobId): self
    {
        return new self("Delegated job {$jobId} has already ended.");
    }
}
