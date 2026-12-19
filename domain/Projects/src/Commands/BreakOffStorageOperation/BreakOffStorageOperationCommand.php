<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\BreakOffStorageOperation;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Resources\ProjectResource;

/**
 * Records that a try of a project's storage work broke off on an error nobody foresaw.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class BreakOffStorageOperationCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(StorageOperation::class)]
        public string $operationId,
        public BreakOffStorageOperationData $data,
    ) {}
}
