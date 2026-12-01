<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Exceptions;

use App\Agents\Drivers\Work\DriverWork;
use RuntimeException;

/**
 * A driver worker took more wakes in one second than real work sends: a cycle that feeds itself, which the worker
 * slows down and reports once.
 */
final class WorkerOverPace extends RuntimeException
{
    public static function forProcess(string $processId): self
    {
        return new self(sprintf(
            'The driver worker for %s took more than %d wakes in one second; it pauses so a cycle cannot run away.',
            $processId,
            DriverWork::WAKES_PER_SECOND_LIMIT,
        ));
    }
}
