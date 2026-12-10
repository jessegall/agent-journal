<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Projects;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Http\ListPage\ItemQuery;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionSetData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use App\Deprecated\Http\Pages\ListPage\Enums\ItemMark;
use App\Deprecated\Http\Pages\Projects\ProjectShowPage;
use App\Deprecated\Http\Pages\Projects\Resolvers\GithubAccountDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\MachineFoldersDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectExportAttemptDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectExportAvailabilityDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectExportItemsDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectExportRefusalDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectsDataResolver;
use App\Deprecated\Http\View\Projects\ProjectListItemData;
use App\Deprecated\Projects\Data\ProjectData;
use App\Deprecated\Projects\Data\ProjectExportAttemptData;
use App\Deprecated\Projects\Data\ProjectExportListItemData;
use App\Deprecated\Projects\Data\RepositoryAccountData;
use App\Deprecated\Projects\Data\RepositoryImportData;
use App\Deprecated\Projects\Resources\HostMachineFolderResource;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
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
 *
 * @deprecated
 */
#[TypeScript]
abstract class ProjectsPageLayout extends ListPageLayout
{
    public const string COMPONENT = 'projects/Index';

    #[Hidden, FromContainer(ProjectExportRefusalDataResolver::class)]
    public ProjectExportRefusalDataResolver $refusalReader;

    #[Hidden, FromContainer(ProjectsDataResolver::class)]
    public ProjectsDataResolver $projectReader;

    #[Hidden, FromContainer(ProjectExportItemsDataResolver::class)]
    public ProjectExportItemsDataResolver $exportReader;

    #[Hidden, FromContainer(MachineFoldersDataResolver::class)]
    public MachineFoldersDataResolver $folderReader;

    #[Hidden, FromContainer(GithubAccountDataResolver::class)]
    public GithubAccountDataResolver $accountReader;

    /**
     * @param  list<ProjectData>  $projects
     * @param  list<ProjectExportListItemData>  $exportItems
     * @param  list<HostMachineFolderResource>  $machineFolders
     */
    public function __construct(
        #[DataCollectionOf(ProjectData::class), DataResolver(ProjectsDataResolver::class, invalidatedBy: [PageData::Projects])]
        public readonly LiveProp|array $projects,
        #[DataCollectionOf(ProjectExportListItemData::class), DataResolver(ProjectExportItemsDataResolver::class, invalidatedBy: [PageData::Projects])]
        public readonly LiveProp|array $exportItems,
        #[DataResolver(ProjectExportRefusalDataResolver::class, invalidatedBy: [PageData::Projects])]
        public readonly LiveProp|string|null $exportRefusal,
        #[DataResolver(ProjectExportAttemptDataResolver::class, invalidatedBy: [PageData::ExportAttempt])]
        public readonly LiveProp|ProjectExportAttemptData|null $exportAttempt,
        #[DataResolver(ProjectExportAvailabilityDataResolver::class, invalidatedBy: [PageData::Projects])]
        public readonly LiveProp|string|null $exportAvailability,
        #[DataResolver(GithubAccountDataResolver::class, invalidatedBy: [PageData::Projects])]
        public readonly LiveProp|RepositoryAccountData $githubAccount,
        #[DataCollectionOf(HostMachineFolderResource::class), DataResolver(MachineFoldersDataResolver::class, invalidatedBy: [PageData::Projects])]
        public readonly LiveProp|array $machineFolders,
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

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::Projects)];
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
        return $this->refusalReader->resolve();
    }

    /**
     * @return list<ListPageItemData>
     */
    private function items(): array
    {
        $items = [];
        $linked = [];
        $projects = $this->projectReader->resolve();
        $labels = array_column($projects, 'label', 'id');

        foreach ($this->exportReader->resolve() as $export) {
            $items[] = ListPageItemData::from([
                'key' => $export->projectId ?? 'export:'.$export->id,
                'label' => $labels[$export->projectId] ?? $export->name,
                'line' => $export->machinePath,
            ]);

            $linked[] = $export->projectId;
        }

        foreach ($this->folderReader->resolve() as $folder) {
            if ($this->hasLinkedFolder($folder, $linked)) {
                continue;
            }

            $label = $labels[$folder->projectId] ?? $folder->path;
            $items[] = $this->projectItem($folder->projectId, $label, $folder->path);

            $linked[] = $folder->projectId;
        }

        foreach ($projects as $project) {
            if (! $this->hasLinkedProject($project, $linked)) {
                $items[] = $this->projectItem($project->id, $project->label);
            }
        }

        $import = $this->accountReader->resolve()->latestImport;

        if ($this->hasActiveImport($import)) {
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

    private function projectItem(string $id, string $label, string|null $folderPath = null): ListPageItemData
    {
        $href = route(ProjectShowPage::ROUTE, ['project' => $id], false);

        return ProjectListItemData::fromFolder($id, $label, $folderPath, $href);
    }

    /**

     * @param  array<array-key, mixed>  $linked

     */
    private function hasLinkedFolder(HostMachineFolderResource $folder, array $linked): bool
    {
        return in_array($folder->projectId, $linked, true);
    }

    /**

     * @param  array<array-key, mixed>  $linked

     */
    private function hasLinkedProject(ProjectData $project, array $linked): bool
    {
        return in_array($project->id, $linked, true);
    }

    /**

     * @phpstan-assert-if-true =\App\Projects\Data\RepositoryImportData $import

     */
    private function hasActiveImport(RepositoryImportData|Optional $import): bool
    {
        return $import instanceof RepositoryImportData && ! $import->hasEnded;
    }
}
