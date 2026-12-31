<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\NoteMissingPrograms;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(NoteMissingProgramsCommand::class)]
final readonly class NoteMissingProgramsHandler extends CommandHandler
{
    /**
     * Notes it on the project's link.
     */
    public function handle(Project $project): Project
    {
        foreach ($project->findLink() as $link) {
            $link->noteMissingPrograms($project);
        }

        return $project;
    }
}
