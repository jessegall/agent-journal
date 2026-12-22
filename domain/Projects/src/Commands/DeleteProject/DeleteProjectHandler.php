<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProject;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Jobs\RemoveProjectDocker;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Jobs\UndockProject;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Support\StorageContentsReader;
use Generator;

#[Handles(DeleteProjectCommand::class)]
final readonly class DeleteProjectHandler extends CommandHandler
{
    public function __construct(private StorageContentsReader $storageContents, private Journal $journal) {}

    /**
     * Deletes the project, once what stays of it found another place, and writes down what is left of it in the same transaction; its cleanup and the removal of its
     * folders' Docker run after the commit.
     *
     * @param  DeleteProjectCommand  $command
     * @param  Actor  $actor
     * @param  Project  $project
     * @param  DeleteProjectData  $data
     * @return Generator<int, RemoveProjectDocker|RemoveProjectLeftover|UndockProject, mixed, ProjectLeftover>
     */
    public function handle(
        DeleteProjectCommand $command,
        Actor $actor,
        Project $project,
        DeleteProjectData $data,
    ): Generator {
        foreach ($this->journal->extensions()->implementing(ProjectRecords::class)->make() as $records) {
            $records->leave($command->projectId, $data->destination, $actor);
        }

        $contents = $this->storageContents->contentsOfEach($project->allVolumeStorages());
        $deleted = ProjectLeftover::create($actor, $project, $project->leftovers($contents));
        $folders = $project->dockerFolders();

        $project->deleteAgreed($contents, $data);

        yield new RemoveProjectLeftover($deleted->id);
        yield new RemoveProjectDocker($folders);
        yield new UndockProject($command->projectId);

        return $deleted;
    }
}
