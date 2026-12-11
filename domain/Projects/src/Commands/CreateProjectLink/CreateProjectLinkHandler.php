<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(CreateProjectLinkCommand::class)]
final readonly class CreateProjectLinkHandler extends CommandHandler
{
    /**
     * Gives the project a link waiting on a new code.
     */
    public function handle(Project $project): Project
    {
        $project->issueLinkCode();

        return $project;
    }
}
