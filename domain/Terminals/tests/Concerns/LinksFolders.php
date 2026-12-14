<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Commands\ConfirmProjectLink\ConfirmProjectLinkCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\LinkedClient;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;

/**
 * Seeds a project whose folder is linked, for the requests the journal command sends with the folder's key.
 */
trait LinksFolders
{
    /**
     * The key of a newly linked folder of a new project of the actor.
     */
    private function linkedFolderKey(Actor $actor): string
    {
        $projects = $this->domain(ProjectsApi::class);

        $created = $this->asActor($actor, fn () => $projects->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ])));

        $projects->createLink($created->id);

        $project = Project::query()->findOrFail($created->id);
        $code = $project->findLink()->get()->oneTimeCode()->get();

        $projects->linkFolder($project->id, UpdateProjectLinkData::from([
            'code' => $code,
            'machine' => 'laptop',
            'folder' => '/Users/someone/journal',
        ]));

        $this->dispatch(new ConfirmProjectLinkCommand($project->id));

        return $project->fresh()->findLink()->get()->key()->get();
    }

    /**
     * The key of a folder linked before the client was installed on machines, which runs the launcher the journal serves.
     */
    private function servedFolderKey(Actor $actor): string
    {
        $key = $this->linkedFolderKey($actor);
        $project = $this->domain(ProjectsApi::class)->findByLinkKey($key)->get();

        $project->findLink()->get()->forceFill(['client' => LinkedClient::Served])->saveQuietly();

        return $key;
    }
}
