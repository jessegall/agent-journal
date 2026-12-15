<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProject;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Jobs\CloseProjectDock;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Generator;

#[Handles(DeleteProjectCommand::class)]
final readonly class DeleteProjectHandler extends CommandHandler
{
    public function __construct(
        private CheckoutGitRunner $git,
        private FolderSourceResolver $folderSources,
    ) {}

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
        $contents = $this->contentsOf($project);
        $deleted = ProjectLeftover::create($actor, $project, $contents);

        $project->deleteAgreed($contents, $data);

        yield new RemoveProjectLeftover($deleted->id);
        yield new CloseProjectDock($command->projectId);

        return $deleted;
    }

    /**
     * What only each volume of the project holds, by the id of its storage.
     *
     * @param  Project  $project
     * @return array<string, StorageContentsData>
     */
    private function contentsOf(Project $project): array
    {
        $contents = [];

        foreach ($project->allVolumeStorages() as $storage) {
            $contents[$storage->id] = $this->git->contentsOf($this->folderSources->sourceOf($storage));
        }

        return $contents;
    }
}
