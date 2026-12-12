<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;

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
        $projects = $this->domain(ProjectsStore::class);

        $created = $this->asActor($actor, fn () => $projects->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ])));

        $projects->createLink($created->id);
        $project = Project::query()->findOrFail($created->id);
        $code = $project->currentLink()->get()->oneTimeCode()->get();

        $projects->linkFolder($project->id, UpdateProjectLinkData::from([
            'code' => $code,
            'folder' => '/Users/someone/journal',
        ]));

        return $project->currentLink()->get()->key()->get();
    }
}
