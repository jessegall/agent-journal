<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Projects\Data\AddProjectDialogData;
use Domain\Projects\Http\Resolvers\AddProjectDialogDataResolver;
use Domain\Projects\Models\Project;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Every project, newest number first: the list every project page shows.
 *
 * @extends ListPageLayout<Project>
 */
abstract class ProjectsPageLayout extends ListPageLayout
{
    /**
     * The add project dialog the New project action opens.
     */
    #[DataResolver(AddProjectDialogDataResolver::class)]
    public ClosureLazy|AddProjectDialogData $addProject;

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
        $primary = AddProjectDialogData::action();

        $unusedFiles = PageActionData::visit(__('projects.pages.unused_files.title'), route('projects.unused-files'));
        $deleted = PageActionData::visit(__('projects.pages.deleted_projects.title'), route('projects.deleted'));

        return PageActionSetData::withOptions($primary, [$unusedFiles, $deleted]);
    }

    /**
     * The dialog that asks where the new project is.
     */
    #[Override]
    protected function dialogs(): array
    {
        return [
            AddProjectDialogData::pageDialog(),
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
