<?php

declare(strict_types=1);

namespace App\Projects\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Resolver;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\Data\ProjectExportRowData;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectExportCatalogue;

/**
 * Every folder the agent daemon holds, with the project each belongs to once connected, then those the owner asked for
 * that wait for the updater; the page is the owner's alone, so its machine paths reach no one else.
 *
 * @extends Resolver<list<ProjectExportRowData>>
 */
final class ProjectExportsResolver extends Resolver
{
    public function __construct(
        private readonly ProjectExportCatalogue $catalogue,
        private readonly CurrentActor $actors,
        private readonly RepositoryAccounts $repositories,
    ) {}

    /**
     * @return list<ProjectExportRowData>
     */
    public function resolve(): array
    {
        $exports = $this->catalogue->all();
        $waiting = $this->catalogue->waiting();
        $ids = array_map(fn (ProjectExport $export) => $export->id, [...$exports, ...$waiting]);
        $folders = ProjectFolder::findOfExports($ids);
        $reserved = $this->repositories->reservedExports($this->actors->actor(), $ids);
        $visible = fn (ProjectExport $export) => isset($folders[$export->id]) || ! in_array($export->id, $reserved, true);

        $bound = array_map(
            fn (ProjectExport $export) => ProjectExportRowData::fromExport($export, $folders[$export->id] ?? null),
            array_filter($exports, $visible),
        );

        $waiting = array_map(ProjectExportRowData::fromWaiting(...), array_filter($waiting, $visible));

        return [...$bound, ...$waiting];
    }
}
