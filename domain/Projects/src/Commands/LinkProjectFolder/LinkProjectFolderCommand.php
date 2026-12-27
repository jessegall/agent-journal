<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\LinkProjectFolder;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Models\Project;

/**
 * Links a project to the folder its link script reported, with the one-time code the script was started with.
 *
 * @extends ProjectCommand<string>
 */
final readonly class LinkProjectFolderCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public LinkProjectFolderData $data,
    ) {}
}
