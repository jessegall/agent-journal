<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Contracts\SetupOptionReader;
use Domain\Projects\Data\AddProjectDialogData;
use Domain\Projects\Data\FolderListingData;
use Domain\Projects\Data\FolderMatchesData;
use Domain\Projects\Http\Resolvers\FolderListingResolver;
use Domain\Projects\Http\Resolvers\FolderMatchesResolver;
use Domain\Projects\Models\Project;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every project, newest number first: the list every project page shows.
 *
 * @extends ListPageLayout<Project>
 */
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
     * The primary action is a new project; in the menu stand the unused files and the deleted projects.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = AddProjectDialogData::action();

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
        $options = array_filter($this->setupOptions->dialogOptions(), self::hasAddress(...));

        return array_values(array_map(self::wayOf(...), $options));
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
     * Whether the way to connect a project goes to an address of its own.
     */
    private static function hasAddress(SetupOptionData $option): bool
    {
        return $option->href->isDefined();
    }

    /**
     * A way to connect a project as a card that goes to where it starts.
     */
    private static function wayOf(SetupOptionData $option): WayData
    {
        $action = PageActionData::visit($option->title, $option->href->get());

        return WayData::of($option->icon, $action, $option->line);
    }
}
