<?php

declare(strict_types=1);

namespace App\Processes\Commands\RetryProcessRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Policies\ProcessRunPolicy;
use App\Processes\ProcessCommand;
use App\Support\Data\RecordIdentity;

/**
 * A user, or the actor who ran it, retries a lost run: the same line goes through a fresh admission under a new request
 * key and becomes a new run; the old admission is never run again and the old run stays lost.
 *
 * @extends ProcessCommand<RecordIdentity|ProcessRefusalData>
 */
#[HandledBy(RetryProcessRunHandler::class)]
#[Authorize(ProcessRunPolicy::class, AccessType::Edit, record: 'runId', across: ['acrossActors', 'acrossProjects'])]
final readonly class RetryProcessRunCommand extends ProcessCommand
{
    public function __construct(public string $runId, public string $line, public string $requestKey, public string $projectSelectionKey) {}
}
