<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\LinkProjectFolder;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;

#[Handles(LinkProjectFolderCommand::class)]
final readonly class LinkProjectFolderHandler extends CommandHandler
{
    /**
     * Links the project to the reported folder once its code holds.
     */
    public function handle(Project $project, LinkProjectFolderData $data): string
    {
        return $project->linkFolder($data)->key()->getOrThrow(ProjectRefused::linkCodeRefused());
    }
}
