<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every project, newest number first: the list every project page shows.
 *
 * @extends ListPageLayout<Project>
 */
abstract class ProjectsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(ProjectsStore::class)]
    public ProjectsStore $projects;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'projects/Index';
    }

    /**
     * The heading of the projects page.
     */
    final protected function title(): string
    {
        return 'Projects';
    }

    final protected function query(): Builder
    {
        return $this->projects->listQuery();
    }

    /**
     * Makes the list item for a project.
     *
     * @param  Project  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('projects.show', $record->id);
        $label = "#{$record->number} {$record->name}";

        return new ListPageItemData($record->id, $label, null, $href, Icon::Project);
    }

    /**
     * The notice shown while there are no projects.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Project, 'No projects yet', 'A project names a folder on the host the agents work in.');
    }

    final protected function listHref(): string
    {
        return route('projects.index');
    }
}
