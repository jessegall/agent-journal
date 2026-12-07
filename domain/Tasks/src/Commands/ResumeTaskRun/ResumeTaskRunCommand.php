<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ResumeTaskRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Tasks\Commands\ResumeTaskRun\Support\TaskForRun;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;
use Domain\Tasks\TaskTarget;
use PhpOption\Option;

/**
 * Takes up an unfinished run whose task the actor no longer held, such as after a seat change, keeping its number and
 * its history. Taking the task over from an inbox reads unlocked inbox membership.
 *
 * @extends TaskCommand<int>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(TaskPolicy::class, AccessType::StartTaskRun)]
final readonly class ResumeTaskRunCommand extends TaskCommand implements TaskTarget
{
    public function __construct(public string $runId) {}

    /**
     * The task of the run, locked.
     *
     * @return Option<Task>
     */
    public function readTaskTarget(): Option
    {
        $context = ResolverContext::of(['command' => $this]);

        return ResolverFactory::build(TaskForRun::class, $context)->resolve($this);
    }
}
