<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Commands\Concerns\RequestsFolderAccess;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\FolderAccessGateway;
use Domain\Projects\Support\SharedProjectsFolder;
use Generator;

#[Handles(UpdateProjectCommand::class)]
final readonly class UpdateProjectHandler extends CommandHandler
{
    use RequestsFolderAccess;

    public function __construct(
        private FolderAccessGateway $requests,
        private SharedProjectsFolder $sharedFolder,
    ) {}

    /**
     * Updates the project with the given changes; a folder it moved to is requested and checked, as when it was first
     * connected.
     *
     * @param  Project  $project
     * @param  UpdateProjectData  $data
     * @return Generator<int, InspectFolder, mixed, Project>
     */
    public function handle(Project $project, UpdateProjectData $data): Generator
    {
        $project->updateWith($this->sharedFolder->availability(), $data);

        foreach ($data->givenFolder() as $folder) {
            foreach ($project->findFolderStorage()->filter(self::isNotChecked(...)) as $moved) {
                yield from $this->requestAccessTo($project, $moved, $folder);
            }
        }

        return $project;
    }

    /**
     * Whether the folder was not checked since it was written down.
     */
    private static function isNotChecked(ProjectStorage $storage): bool
    {
        return $storage->status->is(ProjectStorageStatus::NotChecked);
    }
}
