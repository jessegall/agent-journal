<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use App\Deprecated\Projects\Data\ProjectExportListItemData;
use App\Deprecated\Projects\Dtos\ProjectExport;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Resolvers\Projects\ProjectFolderResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Every folder the agent daemon holds, with the project each belongs to once connected, then those the owner asked for
 * that wait for the updater; the page is the owner's alone, so its machine paths reach no one else.
 *
 * @extends PageDataResolver<list<ProjectExportListItemData>>
 */
#[Scoped]
final class ProjectExportItemsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProjectExportCatalogue $catalogue,
        private readonly CurrentActor $actors,
        private readonly RepositoryAccountSource $repositories,
    ) {}

    /**
     * @return list<ProjectExportListItemData>
     */
    protected function resolveValue(): array
    {
        $exports = $this->catalogue->all();
        $waiting = $this->catalogue->waiting();
        $ids = array_map(fn (ProjectExport $export) => $export->id, [...$exports, ...$waiting]);
        $folders = ProjectFolderResolver::forExports($ids)->resolve();
        $actor = $this->actors->actor();
        $reserved = $this->repositories->reservedExports($actor, $ids);

        return $this->itemsFor($exports, $waiting, $folders, $reserved);
    }

    /**
     * @param  list<ProjectExport>  $exports
     * @param  array<string, ProjectFolder>  $folders
     * @param  list<string>  $reserved
     * @return array<int, ProjectExport>
     */
    private function visibleExports(array $exports, array $folders, array $reserved): array
    {
        return array_filter(
            $exports,
            fn (ProjectExport $export) => isset($folders[$export->id]) || ! in_array($export->id, $reserved, true),
        );
    }

    /**
     * @param  list<ProjectExport>  $exports
     * @param  list<ProjectExport>  $waiting
     * @param  array<string, ProjectFolder>  $folders
     * @param  list<string>  $reserved
     * @return list<ProjectExportListItemData>
     */
    private function itemsFor(array $exports, array $waiting, array $folders, array $reserved): array
    {
        $boundExports = $this->visibleExports($exports, $folders, $reserved);
        $waitingExports = $this->visibleExports($waiting, $folders, $reserved);

        $bound = array_map(
            fn (ProjectExport $export) => ProjectExportListItemData::fromExport($export, $folders[$export->id] ?? null),
            $boundExports,
        );

        $waitingItems = array_map(ProjectExportListItemData::fromWaiting(...), $waitingExports);

        return [
            ...$bound,
            ...$waitingItems,
        ];
    }
}
