<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProject;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Models\Project;

#[Handles(CreateProjectCommand::class)]
final readonly class CreateProjectHandler extends CommandHandler
{
    /**
     * Creates the project with the next number.
     */
    public function handle(Actor $actor, CreateProjectData $data): Project
    {
        return Project::create($actor, $data);
    }
}
