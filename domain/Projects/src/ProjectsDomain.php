<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Pages\Setups\Contracts\SetupOptionProvider;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Http\Setups\FolderSetupOption;
use Domain\Projects\Mcp\Tools\CreateProjectTool;
use Domain\Projects\Mcp\Tools\DeleteProjectTool;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\Models\Project;

/**
 * The Projects domain: a codebase the journal works in: its name and the folder it lives in on the host.
 */
final readonly class ProjectsDomain implements Domain, SetupOptionProvider
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function api(): string
    {
        return ProjectsApi::class;
    }

    public function commands(): array
    {
        return [
            CreateProjectCommand::class,
            UpdateProjectCommand::class,
            DeleteProjectCommand::class,
            CreateProjectLinkCommand::class,
            UpdateProjectLinkCommand::class,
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'project' => Project::class,
        ];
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
        return Navigation::of(new NavigationItem('projects.index', 'Projects', Icon::Project));
    }

    public function childPages(): array
    {
        return [];
    }

    public function setupOptions(): array
    {
        return [
            FolderSetupOption::class,
        ];
    }
}
