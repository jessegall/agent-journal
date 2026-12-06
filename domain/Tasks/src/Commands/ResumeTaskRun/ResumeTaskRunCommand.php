<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ResumeTaskRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Bus\Contracts\RecordCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * Takes up an unfinished run whose task the actor no longer held, such as after a seat change, keeping its number and
 * its history. Taking the task over from an inbox reads unlocked inbox membership.
 *
 * @extends Command<int>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(TaskPolicy::class, AccessType::StartTaskRun)]
final readonly class ResumeTaskRunCommand extends Command implements RecordCommand
{
    public function __construct(public string $runId) {}

    public function subject(): Task
    {
        return TaskResolver::byId(TaskRun::ownedForUpdate($this->runId)->task_id)->locked()->one()->resolve();
    }
}
