<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordWatchedExec;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * Notes the container and Docker exec a watched run's command runs in, so it can be stopped. Only the watched process
 * supervisor runs it.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(RecordWatchedExecHandler::class)]
final readonly class RecordWatchedExecCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $containerId, public string $execId) {}
}
