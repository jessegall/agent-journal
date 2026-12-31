<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Projects\Contracts\SetupOptionReader;
use Domain\Projects\Data\FolderListingData;
use Domain\Projects\Data\FolderMatchesData;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\CodeProjectDialog;
use Domain\Projects\Http\Resolvers\FolderListingResolver;
use Domain\Projects\Http\Resolvers\FolderMatchesResolver;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\RepositoryHostReader;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every project, newest number first: the list every project page shows.
 *
 * @extends ListPageLayout<Project>
 */
#[Dialog(AddProjectDialog::class, CodeProjectDialog::class)]
abstract class ProjectsPageLayout extends ListPageLayout
{
    /**
     * The folders in one folder of the machine, read only when a form opens a folder to pick from.
     */
    #[DataResolver(FolderListingResolver::class)]
    public OptionalProp|FolderListingData $folderListing;

    /**
     * The folders whose names hold the words typed in the picker of a form, read only when it searches.
     */
    #[DataResolver(FolderMatchesResolver::class)]
    public OptionalProp|FolderMatchesData $folderMatches;

    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $setupOptions;

    #[Hidden, FromContainer(RepositoryHostReader::class)]
    public RepositoryHostReader $hosts;

    /**
     * The heading of the projects page.
     */
    #[Override]
    final public function title(): string
    {
        return __('projects.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Project::query()->newestNumberFirst()->listable());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function itemOf(object $record): ListPageItemData
    {
        $item = parent::itemOf($record);

        foreach ($record->remote as $remote) {
            foreach ($this->hosts->hostOf($remote) as $host) {
                $source = $this->hosts->namedSourceOf(ProjectSource::from($record), $record->remoteAddress());

                return $item->withIcon($host->icon)->withTypedLine($source->type->label(), $source->location);
            }
        }

        return $item;
    }

    /**
     * The notice shown while there are no projects.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Project, __('projects.empty_notice.title'), __('projects.empty_notice.text'));
    }

    /**
     * The primary action is a new project; in the menu stand the unused files and the deleted projects.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(
            __('projects.actions.label'),
            DialogReferenceData::to(AddProjectDialog::class),
        );

        $unusedFiles = PageActionData::visit(__('projects.pages.unused_files.title'), route('projects.unused-files'));
        $deleted = PageActionData::visit(__('projects.pages.deleted_projects.title'), route('projects.deleted'));

        return PageActionSetData::withMenu($primary, [$unusedFiles, $deleted]);
    }

    /**
     * Each way a domain offers to connect a project, on the start and landing pages.
     */
    #[Override]
    final protected function ways(): array
    {
        $ways = [];

        foreach ($this->setupOptions->dialogOptions() as $option) {
            foreach ($option->dialog as $dialog) {
                $ways[] = WayData::dialog($option->icon, $dialog, $option->title, $option->line);
            }
        }

        return $ways;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('projects.index');
    }

    /**
     * Its landing page holds no count and no record, so nothing that happens changes it.
     */
    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}
