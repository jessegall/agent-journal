<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Http\Pages\Attributes\Resolver;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectExportAttemptData;
use App\Projects\Data\ProjectExportRowData;
use App\Projects\Data\RepositoryAccountData;
use App\Projects\Resolvers\GithubAccountResolver;
use App\Projects\Resolvers\HostMachineFoldersResolver;
use App\Projects\Resolvers\InstallationIsLocalResolver;
use App\Projects\Resolvers\ListedProjectsResolver;
use App\Projects\Resolvers\ProjectExportAttemptResolver;
use App\Projects\Resolvers\ProjectExportRefusalResolver;
use App\Projects\Resolvers\ProjectExportsResolver;
use App\Projects\Resolvers\ProjectReaderResolver;
use App\Projects\Resources\HostMachineFolderResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page: every project the owner has, and the one shown read beside them, the first when none was chosen;
 * the folders of the machine, why the updater refused the asked ones, the owner's open request to add a folder by
 * its script, and whether the journal runs on the browser's machine.
 */
#[TypeScript]
final class ProjectsPage extends Data
{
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
    ) {}
}
