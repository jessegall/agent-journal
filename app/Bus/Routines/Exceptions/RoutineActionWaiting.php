<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use RuntimeException;

final class RoutineActionWaiting extends RuntimeException
{
    public static function forRun(string $runId): self
    {
        return new self("Waiting for routine {$runId}.");
    }
}
