<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\Scoped;
use App\Http\Scopes\RouteValue;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Http\Requests\TaskProjectRequest;
use Domain\Tasks\Models\Task;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks of one project, whose id the route names.
 */
#[TypeScript]
#[Route('/tasks/projects/{project}', 'tasks.project')]
#[Scoped(Task::class, 'ofProject', new RouteValue('project'))]
#[PageRequest(TaskProjectRequest::class)]
final class ProjectTasksPage extends TasksPageLayout
{
    #[Hidden, FromContainer(ProjectsApi::class)]
    public ProjectsApi $projects;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        $project = $this->projects->findOrFailById($this->projectId());

        return [
            BreadcrumbData::to(__('projects.title'), route('projects.index')),
            BreadcrumbData::to($project->name, route('projects.show', $project->id)),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function shownProject(): Option
    {
        return new Some($this->projectId());
    }

    /**
     * The id of the project the route names.
     */
    private function projectId(): string
    {
        return new RouteValue('project')->in($this->address->request);
    }
}
