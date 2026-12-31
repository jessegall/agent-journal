<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\MoveProjectBranch;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\MoveProjectBranchData;
use Domain\Projects\Models\Project;

/**
 * Asks to move a branch of a project a step forward, and gives the id its answer comes under.
 *
 * @extends ProjectCommand<string>
 */
#[InternalCommand]
final readonly class MoveProjectBranchCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public MoveProjectBranchData $data,
    ) {}
}
