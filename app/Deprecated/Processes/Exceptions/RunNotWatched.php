<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use LogicException;

/**
 * A run was handled as a watched run, but no agent started it with start_process, so it has no container to run in.
 *
 * @deprecated
 */
final class RunNotWatched extends LogicException
{
    public static function of(string $runId): self
    {
        return new self("Process run {$runId} is not a watched run.");
    }
}
