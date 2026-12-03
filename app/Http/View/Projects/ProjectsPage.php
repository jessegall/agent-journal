<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Http\Pages\Attributes\Resolver;
use App\Projects\Data\ProjectData;
use App\Projects\Resolvers\ListedProjectsResolver;
use App\Projects\Resolvers\ProjectExportRefusalResolver;
use App\Projects\Resolvers\ProjectExportsResolver;
use App\Projects\Resolvers\ShownProjectResolver;
use App\Projects\Resources\ProjectExportRowData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page: every project the owner has, and the one shown read beside them, the first when none was chosen;
 * the folders of the machine, and why the updater refused the asked ones, if it did.
 */
#[TypeScript]
final class ProjectsPage extends Data
{
    /**
     * @param  list<ProjectData>  $projects
     * @param  list<ProjectExportRowData>  $exports
     */
    public function __construct(
        #[DataCollectionOf(ProjectData::class), Resolver(ListedProjectsResolver::class)]
        public readonly array $projects,
        #[Resolver(ShownProjectResolver::class)]
        public readonly ProjectReader|null $shown,
        #[DataCollectionOf(ProjectExportRowData::class), Resolver(ProjectExportsResolver::class)]
        public readonly array $exports,
        #[Resolver(ProjectExportRefusalResolver::class)]
        public readonly string|null $exportRefusal,
    ) {}
}
