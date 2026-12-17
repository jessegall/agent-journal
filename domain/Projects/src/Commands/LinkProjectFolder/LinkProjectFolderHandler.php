<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\LinkProjectFolder;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Models\Project;

#[Handles(LinkProjectFolderCommand::class)]
final readonly class LinkProjectFolderHandler extends CommandHandler
{
    /**
     * Links the project to the reported folder once its code holds.
     */
    public function handle(Project $project, LinkProjectFolderData $data): Project
    {
        $holder = Project::query()->holdingFolder($data->machine, $data->folder, $project->id)->option();

        $project->linkFolder($data, $holder);

        return $project;
    }
}
