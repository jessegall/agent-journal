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
     * The heading of the projects page.
     */
    #[Override]
    final protected function title(): string
    {
        return __('projects.title');
    }

    /**
     * {@inheritDoc}
     */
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
            'title' => __('projects.empty_notice.title'),
            'text' => __('projects.empty_notice.text'),
        ]);
    }

    /**
     * The primary action is a new project; behind its caret stand the unused files and the deleted projects.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('projects.actions.label'), 'projects.create');

        $unusedFiles = PageActionData::visit(__('projects.pages.unused_files.title'), route('projects.unused-files'));
        $deleted = PageActionData::visit(__('projects.pages.deleted_projects.title'), route('projects.deleted'));

        return PageActionSetData::withOptions($primary, [$unusedFiles, $deleted]);
    }

    /**
     * The dialog of a new project.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('name', __('projects.creation_forms.label.name'), __('projects.creation_forms.placeholder')),
            CreationFieldData::text('folder', __('projects.creation_forms.label.folder'), '/path/to/the/project'),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateProjectCommand::class);
        $form = CreationFormData::of('projects.create', __('projects.creation_forms.title'), $fields, __('projects.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('projects.index');
    }
}
