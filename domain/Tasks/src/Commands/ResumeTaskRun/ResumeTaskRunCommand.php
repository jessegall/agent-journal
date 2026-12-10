<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ResumeTaskRun;

use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Tasks\TaskCommand;

/**
 * Takes up an unfinished run whose task the actor no longer held, such as after a seat change, keeping its number and
 * its history. Taking the task over from an inbox reads unlocked inbox membership.
 *
 * @extends TaskCommand<int>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class ResumeTaskRunCommand extends TaskCommand
{
    public function __construct(public string $runId) {}
}
