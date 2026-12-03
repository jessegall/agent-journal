<?php

declare(strict_types=1);

namespace App\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectExportCatalogue;
use App\Projects\Resources\ProjectExportRowData;

/**
 * Every folder the agent daemon holds, with the project each belongs to once connected, then those the owner asked for
 * that wait for the updater; the page is the owner's alone, so its machine paths reach no one else.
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

        $bound = array_map(
            fn (ProjectExport $export) => ProjectExportRowData::fromExport($export, $folders[$export->id] ?? null),
            $exports,
        );

        $waiting = array_map(ProjectExportRowData::fromWaiting(...), $this->catalogue->waiting());

        return [
            ...$bound,
            ...$waiting,
        ];
    }
}
