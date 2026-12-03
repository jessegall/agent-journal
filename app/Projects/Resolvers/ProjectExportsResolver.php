<?php

declare(strict_types=1);

namespace App\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectExportCatalogue;
use App\Projects\Resources\ProjectExportRowData;

/**
 * Every folder the installation exports, with the project each belongs to once connected; the page is the owner's
 * alone, so its machine paths reach no one else.
 *
 * @extends Resolver<list<ProjectExportRowData>>
 */
final class ProjectExportsResolver extends Resolver
{
    public function __construct(private readonly ProjectExportCatalogue $catalogue) {}

    /**
     * @return list<ProjectExportRowData>
     */
    public function resolve(): array
    {
        $exports = $this->catalogue->all();
        $folders = ProjectFolder::findOfExports(array_map(fn (ProjectExport $export) => $export->id, $exports));

        return array_map(
            fn (ProjectExport $export) => ProjectExportRowData::fromExport($export, $folders[$export->id] ?? null),
            $exports,
        );
    }
}
