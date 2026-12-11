<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;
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

    final protected function query(): ListQuery
    {
        return $this->projects->listQuery();
    }

    /**
     * The notice shown while there are no projects.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Project, 'No projects yet', 'A project names a folder on the host the agents work in.');
    }

    /**
     * The primary action: a new project.
     */
    final protected function actions(): PageActionSetData
    {
        $create = PageActionData::dialog('New project', 'projects.create');

        return new PageActionSetData($create, $this->recordActions(), [], '');
    }

    /**
     * The actions of the project a page shows beside the list; none on the list alone.
     *
     * @return list<PageActionData>
     */
    protected function recordActions(): array
    {
        return [];
    }

    /**
     * The dialogs of the project a page shows beside the list; none on the list alone.
     *
     * @return list<CreationFormData>
     */
    protected function recordForms(): array
    {
        return [];
    }

    /**
     * The dialog of a new project.
     */
    final protected function creationForms(): array
    {
        $fields = [
            new CreationFieldData('name', 'Name', CreationFieldType::Text, 'Project name'),
            new CreationFieldData('folder', 'Folder', CreationFieldType::Text, '/path/to/the/project'),
        ];

        $form = CreationFormData::of('projects.create', 'New project', $fields, 'Create project', route('projects.store'));

        return [
            $form,
            ...$this->recordForms(),
        ];
    }

    final protected function listHref(): string
    {
        return route('projects.index');
    }
}
