<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProject;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Jobs\CloseProjectDock;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Support\StorageContentsReader;
use Generator;

#[Handles(DeleteProjectCommand::class)]
final readonly class DeleteProjectHandler extends CommandHandler
{
    public function __construct(private StorageContentsReader $storageContents) {}

    /**
     * Deletes the project and writes down what is left of it in the same transaction; its cleanup runs after the commit.
     *
     * @param  DeleteProjectCommand  $command
     * @param  Actor  $actor
     * @param  Project  $project
     * @param  DeleteProjectData  $data
     * @return Generator<int, RemoveProjectLeftover|CloseProjectDock, mixed, ProjectLeftover>
     */
    public function handle(
        DeleteProjectCommand $command,
        Actor $actor,
        Project $project,
        DeleteProjectData $data,
    ): Generator {
        $contents = $this->storageContents->volumeContentsOf($project);
        $deleted = ProjectLeftover::create($actor, $project, $contents);

        $project->deleteAgreed($contents, $data);

        yield new RemoveProjectLeftover($deleted->id);
        yield new CloseProjectDock($command->projectId);

        return $deleted;
    }
}
