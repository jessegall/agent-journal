<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ConfirmProjectLink;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Links a project to the folder its link script reported, once the owner confirms it.
 */
final readonly class ConfirmProjectLinkCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
