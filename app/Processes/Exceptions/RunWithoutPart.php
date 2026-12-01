<?php

declare(strict_types=1);

namespace App\Processes\Exceptions;

use RuntimeException;

/**
 * A run moved past its wait with no part started, which a run that is still going cannot be.
 */
final class RunWithoutPart extends RuntimeException
{
    public static function movedOn(string $runId): self
    {
        return new self("Run {$runId} moved on with no part started.");
    }
}
