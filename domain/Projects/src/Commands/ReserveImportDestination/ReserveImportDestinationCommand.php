<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReserveImportDestination;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Reserves a new volume of the project for one try of an import, with the work of filling it.
 */
final readonly class ReserveImportDestinationCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
