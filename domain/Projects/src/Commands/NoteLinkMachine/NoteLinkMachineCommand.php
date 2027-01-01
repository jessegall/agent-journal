<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\NoteLinkMachine;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\NoteLinkMachineData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Notes on a project's link which machine a program connected from in its folder.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class NoteLinkMachineCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public NoteLinkMachineData $data,
    ) {}
}
