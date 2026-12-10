<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Connections\ProjectsRequest;
use App\Projects\Data\ProjectExportListItemData;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectExportCatalogue;
use App\Resolvers\Projects\ProjectResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The connected folder of the project the address names, as the folder list shows it; none when the project has none.
 * The folder is read through the project, so no other project's folder is ever returned.
 *
 * @extends PageDataResolver<ProjectExportListItemData|null>
 */
#[Scoped]
final class ProjectFolderDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProjectsRequest $request,
        private readonly ProjectExportCatalogue $catalogue,
    ) {}

    protected function resolveValue(): ProjectExportListItemData|null
    {
        $project = ProjectResolver::one($this->request->targetId())->resolve()->loadMissing('folders.project');
        $folder = $project->folders->first();

        if ($folder === null) {
            return null;
        }

        return $this->itemOf($folder);
    }

    private function itemOf(ProjectFolder $folder): ProjectExportListItemData|null
    {
        $export = $this->catalogue->find($folder->export_id);

        return $export
            ->map(fn (ProjectExport $held) => ProjectExportListItemData::fromExport($held, $folder))
            ->getOrElse(null);
    }
}
