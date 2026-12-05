<?php

declare(strict_types=1);

namespace App\Http\Layouts\Projects;

use App\Http\Contracts\LivePageProps;
use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\Enums\ItemMark;
use App\Http\Pages\ListPage\ItemQuery;
use App\Http\Pages\Projects\ProjectDialogProps;
use App\Http\Pages\Projects\ProjectListItem;
use App\Http\Pages\Projects\ProjectShowPage;
use App\Http\Pages\Projects\Resolvers\GithubAccountResolver;
use App\Http\Pages\Projects\Resolvers\MachineFoldersResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportAttemptResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportItemsResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportRefusalResolver;
use App\Http\Pages\Projects\Resolvers\ProjectsResolver;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectExportAttemptData;
use App\Projects\Data\ProjectExportListItemData;
use App\Projects\Data\RepositoryAccountData;
use App\Projects\Data\RepositoryImportData;
use App\Projects\Resources\HostMachineFolderResource;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Projects page: every project the owner has, and beside them what each page names for its slot; the folders
 * of the machine, why the updater refused the asked ones, the owner's open request to add a folder by
 * its script, and whether the journal runs on the browser's machine.
 *
 * @extends ListPageLayout<ListPageItemData>
 */
#[TypeScript]
abstract class ProjectsPageLayout extends ListPageLayout
{
    public const string COMPONENT = 'projects/Index';

    /**
     * @param  list<ProjectData>  $projects
     * @param  list<ProjectExportListItemData>  $exportItems
     * @param  list<HostMachineFolderResource>  $machineFolders
     */
    public function __construct(
        #[DataCollectionOf(ProjectData::class), Resolver(ProjectsResolver::class)]
        public readonly array $projects,
        #[DataCollectionOf(ProjectExportListItemData::class), Resolver(ProjectExportItemsResolver::class)]
        public readonly array $exportItems,
        #[Resolver(ProjectExportRefusalResolver::class)]
        public readonly string|null $exportRefusal,
        #[Resolver(ProjectExportAttemptResolver::class)]
        public readonly ProjectExportAttemptData|Optional $exportAttempt,
        #[Resolver(GithubAccountResolver::class)]
        public readonly RepositoryAccountData $githubAccount,
        #[DataCollectionOf(HostMachineFolderResource::class), Resolver(MachineFoldersResolver::class)]
        public readonly array $machineFolders,
        #[Hidden, FromContainer(ProjectDialogProps::class)]
        public readonly ProjectDialogProps $dialog,
    ) {}

    /**
     * The title of the projects page.
     */
    public function title(): string
    {
        return 'Projects';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The rows held in memory: the folders reported or found on the machine, then the projects with no folder, then a
     * repository still being cloned.
     *
     * @return ItemQuery<ListPageItemData>
     */
    protected function query(): ItemQuery
    {
        return ItemQuery::of($this->items());
    }

    protected function itemsOf(Collection $items): array
    {
        return array_values($items->all());
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Project, 'No projects', 'Add a folder or repository to get started.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Project, 'Choose a project', 'Choose a project or a connected folder to see it here.');
    }

    protected function actions(): PageActionSetData
    {
        return PageActionSetData::led(PageActionData::dialog('Add project', 'add-project'));
    }

    /**
     * Why the updater refused the folders asked for, when it did.
     */
    protected function note(): string|null
    {
        return $this->exportRefusal;
    }

    /**
     * The props a page change reloads while the page is open, such as a folder that became ready.
     *
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return [
            'projects',
            'layout',
            'exportItems',
            'exportAttempt',
            'exportRefusal',
            'machineFolders',
            'githubAccount',
        ];
    }

    /**
     * The folder search the add-project dialog keeps current, on a local installation only.
     *
     * @return array<string, mixed>
     */
    protected function extraProps(LivePageProps $live): array
    {
        return $this->dialog->folderSearch();
    }

    /**
     * @return list<ListPageItemData>
     */
    private function items(): array
    {
        $items = [];
        $linked = [];
        $labels = array_column($this->projects, 'label', 'id');

        foreach ($this->exportItems as $export) {
            $items[] = ListPageItemData::from([
                'key' => $export->projectId ?? 'export:'.$export->id,
                'label' => $labels[$export->projectId] ?? $export->name,
                'line' => $export->machinePath,
            ]);

            $linked[] = $export->projectId;
        }

        foreach ($this->machineFolders as $folder) {
            if (in_array($folder->projectId, $linked, true)) {
                continue;
            }

            $label = $labels[$folder->projectId] ?? $folder->path;
            $items[] = $this->projectItem($folder->projectId, $label, $folder->path);

            $linked[] = $folder->projectId;
        }

        foreach ($this->projects as $project) {
            if (! in_array($project->id, $linked, true)) {
                $items[] = $this->projectItem($project->id, $project->label, null);
            }
        }

        $import = $this->githubAccount->latestImport;

        if ($import instanceof RepositoryImportData && ! $import->hasEnded) {
            $items[] = ListPageItemData::from([
                'key' => "import:{$import->id}",
                'label' => $import->fullName,
                'line' => 'Cloning the repository',
                'icon' => Icon::Project,
                'mark' => ItemMark::Busy,
                'markLabel' => 'Clone in progress',
            ]);
        }

        return $items;
    }

    private function projectItem(string $id, string $label, string|null $folderPath): ListPageItemData
    {
        $href = route(ProjectShowPage::ROUTE, ['project' => $id], false);

        return ProjectListItem::of($id, $label, $folderPath, $href);
    }
}
