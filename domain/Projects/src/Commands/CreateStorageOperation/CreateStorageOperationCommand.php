<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateStorageOperation;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\CreateStorageOperationData;
use Domain\Projects\Models\Project;

/**
 * Writes down work another domain does on the project's newest volume, such as filling it with a clone, so the volume is
 * ready only once that work ends well.
 */
final readonly class CreateStorageOperationCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public CreateStorageOperationData $data,
    ) {}
}
