<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordWatchedExec;

use App\Deprecated\Processes\ProcessCommand;

/**
 * Notes the container and Docker exec a watched run's command runs in, so it can be stopped. Only the watched process
 * supervisor runs it.
 *
 * @extends ProcessCommand<null>
 *
 * @deprecated
 */
final readonly class RecordWatchedExecCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $containerId, public string $execId) {}
}
