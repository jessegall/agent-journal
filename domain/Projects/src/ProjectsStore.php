<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The reads and writes of the Projects domain.
 */
final readonly class ProjectsStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The project with the id, if there is one.
     *
     * @return Option<Project>
     */
    public function find(string $id): Option
    {
        return Project::findById($id);
    }

    /**
     * Returns the project with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Project
    {
        return Project::query()->withId($id)->firstOrFail();
    }

    /**
     * Every project, newest number first, for a list page to page.
     *
     * @return Builder<Project>
     */
    public function listQuery(): Builder
    {
        return Project::query()->newestNumberFirst();
    }

    /**
     * The project whose link waits on the code, while the code has not run out.
     *
     * @return Option<Project>
     */
    public function findWaitingOnLinkCode(string $code): Option
    {
        $digest = ProjectLink::digestOf($code);
        $project = Project::query()->linkWaitingOnDigest($digest)->first();

        return Option::fromValue($project);
    }

    /**
     * The project a linked folder's key belongs to.
     *
     * @return Option<Project>
     */
    public function findByLinkKey(string $key): Option
    {
        $digest = ProjectLink::digestOf($key);
        $project = Project::query()->linkedByKeyDigest($digest)->first();

        return Option::fromValue($project);
    }

    /**
     * The project's link to a folder, when it has one.
     *
     * @return Option<ProjectLink>
     */
    public function linkOf(Project $project): Option
    {
        $link = $project->link()->first();

        return Option::fromValue($link);
    }

    // ----------[ Writes ]----------

    /**
     * Creates a project for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateProjectData $data): ProjectResource
    {
        return $this->commands->dispatch(new CreateProjectCommand($actor->getKey(), $data));
    }

    /**
     * Updates the project and gives back its resource.
     */
    public function update(Actor $actor, string $projectId, UpdateProjectData $data): ProjectResource
    {
        return $this->commands->dispatch(new UpdateProjectCommand(
            $actor->getKey(),
            $projectId,
            $data,
        ));
    }

    /**
     * Gives the project a link that waits on a new one-time code.
     */
    public function createLink(Actor $actor, string $projectId): ProjectResource
    {
        return $this->commands->dispatch(new CreateProjectLinkCommand($actor->getKey(), $projectId));
    }

    /**
     * Links the project to the folder its link script reported.
     */
    public function updateLink(Actor $actor, string $projectId, UpdateProjectLinkData $data): ProjectResource
    {
        $command = new UpdateProjectLinkCommand($actor->getKey(), $projectId, $data);

        return $this->commands->dispatch($command);
    }

    /**
     * Deletes the project.
     */
    public function delete(Actor $actor, string $projectId): void
    {
        $this->commands->dispatch(new DeleteProjectCommand($actor->getKey(), $projectId));
    }
}
