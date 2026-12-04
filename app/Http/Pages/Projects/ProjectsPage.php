<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Contracts\LivePageProps;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageLayoutData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\Enums\RowMark;
use App\Http\Pages\PageObject;
use App\Http\Pages\Projects\Resolvers\GithubAccountResolver;
use App\Http\Pages\Projects\Resolvers\HostMachineFoldersResolver;
use App\Http\Pages\Projects\Resolvers\InstallationIsLocalResolver;
use App\Http\Pages\Projects\Resolvers\ListedProjectsResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportAttemptResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportRefusalResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportsResolver;
use App\Http\Pages\Projects\Resolvers\ProjectReaderResolver;
use App\Http\View\Projects\ProjectReader;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectExportAttemptData;
use App\Projects\Data\ProjectExportRowData;
use App\Projects\Data\RepositoryAccountData;
use App\Projects\Data\RepositoryImportData;
use App\Projects\Resources\HostMachineFolderResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page: every project the owner has, and the one shown read beside them, the first when none was chosen;
 * the folders of the machine, why the updater refused the asked ones, the owner's open request to add a folder by
 * its script, and whether the journal runs on the browser's machine.
 */
#[TypeScript]
final class ProjectsPage extends PageObject
{
    public const string COMPONENT = 'projects/Index';

    private const string ROUTE = 'connections.projects';

    public readonly ListPageLayoutData $layout;

    /**
     * @param  list<ProjectData>  $projects
     * @param  list<ProjectExportRowData>  $exports
     * @param  list<HostMachineFolderResource>  $machineFolders
     */
    public function __construct(
        #[DataCollectionOf(ProjectData::class), Resolver(ListedProjectsResolver::class)]
        public readonly array $projects,
        #[Resolver(ProjectReaderResolver::class)]
        public readonly ProjectReader|Optional $shown,
        #[DataCollectionOf(ProjectExportRowData::class), Resolver(ProjectExportsResolver::class)]
        public readonly array $exports,
        #[Resolver(ProjectExportRefusalResolver::class)]
        public readonly string|null $exportRefusal,
        #[Resolver(ProjectExportAttemptResolver::class)]
        public readonly ProjectExportAttemptData|null $exportAttempt,
        #[Resolver(InstallationIsLocalResolver::class)]
        public readonly bool $isLocalInstallation,
        #[Resolver(GithubAccountResolver::class)]
        public readonly RepositoryAccountData $githubAccount,
        #[DataCollectionOf(HostMachineFolderResource::class), Resolver(HostMachineFoldersResolver::class)]
        public readonly array $machineFolders,
        #[Hidden, FromContainer(ProjectDialogProps::class)]
        public readonly ProjectDialogProps $dialog,
    ) {
        $this->layout = ListPageLayoutData::forRows(
            $this->title(),
            route(self::ROUTE, absolute: false),
            $this->rows(),
            new PageNoticeData(Icon::Project, 'No projects', 'Add a folder or repository to get started.'),
            PageActionSetData::led(PageActionData::dialog('Add project', 'add-project')),
            $this->shown instanceof ProjectReader ? $this->shown->project->id : null,
            $this->exportRefusal,
            new PageNoticeData(Icon::Project, 'Choose a project', 'Choose a project or a connected folder to see it here.'),
        );
    }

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
    protected function liveProps(): array
    {
        return [
            'projects',
            'layout',
            'shown',
            'exports',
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
     * @return list<ListPageRowData>
     */
    private function rows(): array
    {
        $rows = [];
        $linked = [];
        $labels = array_column($this->projects, 'label', 'id');

        foreach ($this->exports as $export) {
            $rows[] = new ListPageRowData(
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

            $rows[] = $this->projectRow(
                $folder->projectId,
                $labels[$folder->projectId] ?? $folder->path,
                $folder->path,
                Icon::Connections,
            );
            $linked[] = $folder->projectId;
        }

        foreach ($this->projects as $project) {
            if (! in_array($project->id, $linked, true)) {
                $rows[] = $this->projectRow($project->id, $project->label, 'No folder', Icon::Project);
            }
        }

        $import = $this->githubAccount->latestImport;

        if ($import instanceof RepositoryImportData && in_array($import->status, ['waiting', 'cloning'], true)) {
            $rows[] = new ListPageRowData(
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

    private function projectRow(string $id, string $label, string $line, Icon $icon): ListPageRowData
    {
        return new ListPageRowData($id, $label, $line, route(self::ROUTE, ['shown' => $id], false), $icon);
    }
}
