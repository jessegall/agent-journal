<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectHandler;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectHandler;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectHandler;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Mcp\Tools\CreateProjectTool;
use Domain\Projects\Mcp\Tools\DeleteProjectTool;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Projects domain: a codebase the journal works in: its name and the folder it lives in on the host. The one way in for every other part.
 */
final readonly class ProjectsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateProjectHandler::class,
            UpdateProjectHandler::class,
            DeleteProjectHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateProjectTool::class,
            UpdateProjectTool::class,
            DeleteProjectTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['project' => Project::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new ProjectSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('projects.index', 'Projects', Icon::Project),
        );
    }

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
