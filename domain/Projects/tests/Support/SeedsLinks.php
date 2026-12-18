<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\ProjectsApi;

/**
 * Seeds projects whose link waits, and the reports of a link script.
 */
trait SeedsLinks
{
    /**
     * A project of the actor whose link waits, with the code it waits on.
     *
     * @param  Actor  $actor
     * @param  string  $folder
     * @return array{0: Project, 1: string}
     */
    private function waitingProject(Actor $actor, string $folder = '/projects/journal'): array
    {
        $data = CreateProjectData::from([
            'name' => 'Journal',
            'folder' => $folder,
        ]);

        return $this->waitingProjectOf($actor, $data);
    }

    /**
     * A project of the actor without a folder whose link waits, with the code it waits on.
     *
     * @param  Actor  $actor
     * @return array{0: Project, 1: string}
     */
    private function waitingProjectWithoutFolder(Actor $actor): array
    {
        $data = CreateProjectData::from([
            'name' => 'Journal',
        ]);

        return $this->waitingProjectOf($actor, $data);
    }

    /**
     * The project made of the values, whose link waits, with the code it waits on.
     *
     * @param  Actor  $actor
     * @param  CreateProjectData  $data
     * @return array{0: Project, 1: string}
     */
    private function waitingProjectOf(Actor $actor, CreateProjectData $data): array
    {
        $projects = $this->domain(ProjectsApi::class);
        $created = $this->asActor(
            $actor,
            fn () => $projects->create(
                name: $data->name,
                startsChat: $data->startsChat,
                startsRepository: $data->startsRepository,
                remote: $data->remote,
                folder: $data->folder,
            ),
        );

        $projects->createLink($created->id);

        $project = Project::query()->findOrFail($created->id);

        return [
            $project,
            $this->linkOf($project)->oneTimeCode()->get(),
        ];
    }

    /**
     * Sends the folder of the machine with the code, as the link script does.
     */
    private function sendReport(Project $project, string $code, string $folder = '/Users/someone/journal'): void
    {
        $data = LinkProjectFolderData::from([
            'code' => $code,
            'machine' => 'laptop',
            'folder' => $folder,
            'remote' => 'git@example.com:someone/journal.git',
        ]);

        $this->dispatch(new LinkProjectFolderCommand($project->id, $data));
    }

    /**
     * The project's link as it is now.
     */
    private function linkOf(Project $project): ProjectLink
    {
        return $project->fresh()->findLink()->get();
    }
}
