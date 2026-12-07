<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ApplyTaskDependencies;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use Domain\Tasks\Data\GraphVersion;
use Domain\Tasks\Dtos\TaskDependencyPair;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Adds and removes several waits among a plan's tasks at once, only against the graph version they were read at, and
 * answers the graph's new version.
 *
 * @extends TaskCommand<GraphVersion>
 */
#[HandledBy(ApplyTaskDependenciesHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::Edit)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class ApplyTaskDependenciesCommand extends TaskCommand
{
    /**
     * @param  list<string>  $taskIds  the plan's tasks, whose graph the version is of
     * @param  list<TaskDependencyPair>  $added
     * @param  list<TaskDependencyPair>  $removed
     */
    public function __construct(
        public array $taskIds,
        public string $baseVersion,
        public array $added,
        public array $removed,
    ) {}
}
