<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkChoice;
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

        $projects->linkFolder($project->id, LinkProjectFolderData::from([
            'code' => $code,
            'machine' => 'laptop',
            'folder' => '/Users/someone/journal',
        ]));

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        return $project->fresh()->findLink()->get()->key()->get();
    }
}
