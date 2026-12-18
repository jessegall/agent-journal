<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ChangeProjectDocker;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ChangeProjectDockerData;
use Domain\Projects\Jobs\StopProjectDocker;
use Domain\Projects\Models\Project;
use Generator;

#[Handles(ChangeProjectDockerCommand::class)]
final readonly class ChangeProjectDockerHandler extends CommandHandler
{
    /**
     * Changes whether the project allows Docker; turned off, its folders' daemons stop after the commit and keep their
     * data.
     *
     * @param  ChangeProjectDockerCommand  $command
     * @param  Project  $project
     * @param  ChangeProjectDockerData  $data
     * @return Generator<int, StopProjectDocker, mixed, Project>
     */
    public function handle(
        ChangeProjectDockerCommand $command,
        Project $project,
        ChangeProjectDockerData $data,
    ): Generator {
        $project->changeDocker($data);

        if ($project->is_docker_allowed === false) {
            yield new StopProjectDocker($command->projectId);
        }

        return $project;
    }
}
