<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProject;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Models\Project;
use Generator;

#[Handles(CreateProjectCommand::class)]
final readonly class CreateProjectHandler extends CommandHandler
{
    /**
     * Creates the project with the next number; its folder, when given, is connected as Connect a folder connects one.
     */
    public function handle(Actor $actor, CreateProjectData $data): Generator
    {
        $project = Project::create($actor, $data);

        if ($data->folder !== '') {
            $folder = RequestFolderAccessData::from(['folder' => $data->folder]);

            yield new RequestFolderAccessCommand($project->id, $folder);
        }

        return $project;
    }
}
