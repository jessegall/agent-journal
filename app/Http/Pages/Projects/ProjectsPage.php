<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Contracts\LivePageProps;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\ListPageLayoutData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\Enums\RowMark;
use App\Http\Pages\PageObject;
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
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Projects page: every project the owner has, and beside them what each page names for its slot; the folders
 * of the machine, why the updater refused the asked ones, the owner's open request to add a folder by
 * its script, and whether the journal runs on the browser's machine.
 */
#[TypeScript]
abstract class ProjectsPage extends PageObject
{
    public const string COMPONENT = 'projects/Index';

    private const string ROUTE = 'connections.projects';

    /**
     * The list of projects and folders, and what the page names for the slot beside it.
     */
    #[Computed]
    public ListPageLayoutData $layout {
        get => $this->layout ??= $this->layoutOf();
    }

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
     * The props a page change reloads while the page is open, such as a folder that became ready.
     *
     * @return list<string>
     */
    /**
     * The key of the row the page is about; none on the list alone.
     */
    protected function selectedKey(): string|null
    {
        return null;
    }

    /**
     * The component drawn beside the list; none for the notice that says where to start.
     */
    protected function slotComponent(): PageComponentData|null
    {
        return null;
    }

    protected function liveProps(): array
    {
        return [
            'projects',
            'layout',
            'target',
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
    private function rows(): array
    {
        $rows = [];
        $linked = [];
        $labels = array_column($this->projects, 'label', 'id');

        foreach ($this->exportItems as $export) {
            $rows[] = new ListPageItemData(
                $export->projectId ?? 'export:'.$export->id,
                $labels[$export->projectId] ?? $export->name,
                $export->machinePath,
            );

            $linked[] = $export->projectId;
        }

        foreach ($this->machineFolders as $folder) {
            if (in_array($folder->projectId, $linked, true)) {
                continue;
            }

            $label = $labels[$folder->projectId] ?? $folder->path;
            $rows[] = $this->projectRow($folder->projectId, $label, $folder->path);

            $linked[] = $folder->projectId;
        }

        foreach ($this->projects as $project) {
            if (! in_array($project->id, $linked, true)) {
                $rows[] = $this->projectRow($project->id, $project->label, null);
            }
        }

        $import = $this->githubAccount->latestImport;

        if ($import instanceof RepositoryImportData && ! $import->hasEnded) {
            $rows[] = new ListPageItemData(
                "import:{$import->id}",
                $import->fullName,
                'Cloning the repository',
                icon: Icon::Project,
                mark: RowMark::Busy,
                markLabel: 'Clone in progress',
            );
        }

        return $rows;
    }

    private function projectRow(string $id, string $label, string|null $folderPath): ListPageItemData
    {
        $href = route(ProjectShowPage::ROUTE, ['project' => $id], false);

        return ProjectListItem::of($id, $label, $folderPath, $href);
    }

    private function layoutOf(): ListPageLayoutData
    {
        $empty = new PageNoticeData(Icon::Project, 'No projects', 'Add a folder or repository to get started.');
        $actions = PageActionSetData::led(PageActionData::dialog('Add project', 'add-project'));
        $start = new PageNoticeData(Icon::Project, 'Choose a project', 'Choose a project or a connected folder to see it here.');
        $listHref = route(self::ROUTE, absolute: false);

        return ListPageLayoutData::forRows(
            $this->title(),
            $listHref,
            $this->rows(),
            $empty,
            $actions,
            $this->selectedKey(),
            $this->exportRefusal,
            $start,
            $this->slotComponent() ?? Optional::create(),
        );
    }
}
