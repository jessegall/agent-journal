<?php

declare(strict_types=1);

namespace App\Projects;

use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectFolder;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\PrepareProjectFolder;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;

/**
 * Connects an exported folder as a project: an export the installation lists becomes a new project with its default
 * environment and a reserved folder, prepared after the change commits; connecting it again retries a failed
 * preparation and changes nothing else.
 */
final readonly class ProjectFolderService
{
    public function __construct(private ProjectExportCatalogue $exports, private Dispatcher $jobs) {}

    /**
     * @throws ProjectFolderRefused
     */
    public function connect(string $export, string $label): ProjectFolder
    {
        $this->exports->find($export)->getOrThrow(ProjectFolderRefused::unknownExport($export));
        $folder = ProjectFolder::findOfExport($export) ?? $this->reserve($export, $label);
        $folder->retry();
        $this->jobs->dispatch(new PrepareProjectFolder($folder->id));

        return $folder;
    }

    private function reserve(string $export, string $label): ProjectFolder
    {
        $project = Project::create("folder-{$export}-".Str::lower(Str::random(6)), $label);
        Environment::createForDefault($project);

        return ProjectFolder::create($project, $export) ?? throw ProjectFolderRefused::exportTaken($export);
    }
}
