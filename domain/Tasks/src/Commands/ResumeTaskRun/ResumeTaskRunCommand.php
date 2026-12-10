<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ResumeTaskRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Takes up an unfinished run whose task the actor no longer held, such as after a seat change, keeping its number and
 * its history. Taking the task over from an inbox reads unlocked inbox membership.
 *
 * @extends TaskCommand<int>
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(ResumeTaskRunHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::StartRun, record: 'runId', through: 'hasRun')]
final readonly class ResumeTaskRunCommand extends TaskCommand
{
    public function __construct(public string $runId) {}
}
