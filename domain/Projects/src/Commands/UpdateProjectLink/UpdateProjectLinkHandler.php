<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProjectLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Models\Project;

#[Handles(UpdateProjectLinkCommand::class)]
final readonly class UpdateProjectLinkHandler extends CommandHandler
{
    /**
     * Applies the user's choice to the project's link.
     */
    public function handle(Project $project, UpdateProjectLinkData $data): Project
    {
        $project->updateLink($data);

        return $project;
    }
}
