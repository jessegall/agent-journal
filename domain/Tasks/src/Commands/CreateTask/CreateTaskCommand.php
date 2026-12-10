<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Creates an open task of a project with its title and brief and answers its id; the task takes the journal's next
 * task number and records who created it.
 *
 * @extends TaskCommand<RecordIdentity>
 */
#[Authorize(TaskPolicy::class, AccessType::Create)]
final readonly class CreateTaskCommand extends TaskCommand implements ProjectTarget
{
    public function __construct(
        public string $projectId,
        public string $title,
        public string $brief,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
