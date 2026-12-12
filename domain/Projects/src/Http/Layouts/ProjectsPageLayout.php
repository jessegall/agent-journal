<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Models\Project;
use Override;

/**
 * Every project, newest number first: the list every project page shows.
 *
 * @extends ListPageLayout<Project>
 */
abstract class ProjectsPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    #[Override]
    final public function component(): string
    {
        return 'projects/Index';
    }

    /**
     * The heading of the projects page.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Projects';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Project::query()->newestNumberFirst()->listable());
    }

    /**
     * The notice shown while there are no projects.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Project,
            'title' => 'No projects yet',
            'text' => 'A project is a folder your agents work in.',
        ]);
    }

    /**
     * The primary action: a new project.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New project', 'projects.create');

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new project.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('name', 'Name', 'Project name'),
            CreationFieldData::text('folder', 'Folder', '/path/to/the/project'),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateProjectCommand::class);
        $form = CreationFormData::of('projects.create', 'New project', $fields, 'Create project', $address);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('projects.index');
    }
}
