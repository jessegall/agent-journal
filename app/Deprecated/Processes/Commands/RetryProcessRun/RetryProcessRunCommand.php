<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RetryProcessRun;

use App\Deprecated\Processes\Data\ProcessRefusalData;
use App\Deprecated\Processes\ProcessCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A user, or the actor who ran it, retries a lost run: the same line goes through a fresh admission under a new request
 * key and becomes a new run; the old admission is never run again and the old run stays lost.
 *
 * @extends ProcessCommand<RecordIdentity|ProcessRefusalData>
 *
 * @deprecated
 */
final readonly class RetryProcessRunCommand extends ProcessCommand
{
    public function __construct(public string $runId, public string $line, public string $requestKey, public string $projectSelectionKey) {}
}
