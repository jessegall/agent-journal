<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProject;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Commands\Concerns\RequestsFolderAccess;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Jobs\DockNewProject;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\FolderAccessGateway;
use Domain\Projects\Support\SharedProjectsFolder;
use Generator;

#[Handles(CreateProjectCommand::class)]
final readonly class CreateProjectHandler extends CommandHandler
{
    use RequestsFolderAccess;

    public function __construct(
        private FolderAccessGateway $requests,
        private SharedProjectsFolder $sharedFolder,
    ) {}

    /**
     * Creates the project with the next number; its folder, when given, is connected as Connect a folder connects one, and
     * refused where the installation has no host folders.
     */
    public function handle(Actor $actor, CreateProjectData $data): Generator
    {
        $project = Project::create($actor, $this->sharedFolder->availability(), $data);

        yield new DockNewProject($project->id);

        if ($data->folder !== '') {
            yield from $this->requestFolderAccess($project, $data->folder);
        }

        return $project;
    }
}
