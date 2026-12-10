<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The way into the Projects domain: its reads and writes, for pages, tools, listeners, states and other domains.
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
     * Gives the project with the id, and fails when there is none.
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
        return $this->commands->dispatch(new UpdateProjectCommand($actor->getKey(), $projectId, $data));
    }

    /**
     * Deletes the project.
     */
    public function delete(Actor $actor, string $projectId): void
    {
        $this->commands->dispatch(new DeleteProjectCommand($actor->getKey(), $projectId));
    }
}
