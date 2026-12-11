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
        $created = $projects->create($actor, new CreateProjectData('Journal', '/projects/journal'));
        $projects->createLink($actor, $created->id);
        $project = Project::query()->findOrFail($created->id);
        $code = $projects->linkOf($project)->get()->oneTimeCode()->get();
        $projects->linkFolder($actor, $project->id, new UpdateProjectLinkData($code, '/Users/someone/journal'));

        return $projects->linkOf($project)->get()->key()->get();
    }
}
