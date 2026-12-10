<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ClaimWatchedRun;

use App\Deprecated\Processes\ProcessCommand;

/**
 * Claims a watched run for its supervisor under a key of its own, so a second supervisor of the same run finds it
 * taken. Only the watched process supervisor runs it. Answers the run's event key, none for a stale run.
 *
 * @extends ProcessCommand<string>
 *
 * @deprecated
 */
final readonly class ClaimWatchedRunCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $claimKey) {}
}
