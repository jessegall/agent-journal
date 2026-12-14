<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProject;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Projects\Commands\CreateProjectLeftover\CreateProjectLeftoverCommand;
use App\Engine\Projects\Data\CreateProjectLeftoverData;
use App\Engine\Projects\Resources\ProjectLeftoverResource;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Models\Project;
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
     * @param  Project  $project
     * @param  DeleteProjectData  $data
     * @return Generator<int, AtomicCommandBatch|RemoveProjectLeftover, mixed, ProjectLeftoverResource>
     */
    public function handle(DeleteProjectCommand $command, Project $project, DeleteProjectData $data): Generator
    {
        $project->assertLossAgreed($this->contentsOf($project), $data->agreedDigest);

        $leftovers = $project->leftovers();

        $project->delete();

        $deleted = yield $this->atomic(self::stepsOf($command->projectId, $leftovers));

        yield new RemoveProjectLeftover($deleted->id);

        return $deleted;
    }

    /**
     * What only each volume of the project holds.
     *
     * @param  Project  $project
     * @return list<StorageContentsData>
     */
    private function contentsOf(Project $project): array
    {
        $contents = [];

        foreach ($project->allVolumeStorages() as $storage) {
            $contents[] = $this->git->contentsOf($this->folderSources->sourceOf($storage));
        }

        return $contents;
    }

    /**
     * Writes down what is left of the project.
     *
     * @param  string  $projectId
     * @param  CreateProjectLeftoverData  $leftovers
     * @return Generator<int, BusMessage, mixed, ProjectLeftoverResource>
     */
    private static function stepsOf(string $projectId, CreateProjectLeftoverData $leftovers): Generator
    {
        return yield new CreateProjectLeftoverCommand($projectId, $leftovers);
    }
}
