<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CancelProjectLink;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Drops the folder a link script reported; the project keeps the folder it had.
 */
final readonly class CancelProjectLinkCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
