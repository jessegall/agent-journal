<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateStorageOperation;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Records how far a piece of work on a project's storage came, or how it ended.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class UpdateStorageOperationCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $operationId,
        public UpdateStorageOperationData $data,
    ) {}
}
