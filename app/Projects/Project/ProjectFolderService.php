<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\DockerfileImage;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;

/**
 * Connects and prepares exported folders as projects: an export the installation lists becomes a new project with its
 * default environment and a reserved folder, prepared after the change commits by the project manager, which sees only
 * that folder and answers a receipt; connecting it again retries a failed preparation and changes nothing else.
 */
final readonly class ProjectFolderService
{
    public const string PROJECT_IMAGE = 'journal-project-manager';

    /**
     * Where the manager's scripts are in its image.
     */
    public const string PROJECT_SCRIPT_FOLDER = '/opt/project-manager';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProjectFolderResolver $folder,

        // ----------[ Dependencies ]----------

        private ProjectExportCatalogue $exports,
        private Dispatcher $jobs,
        private DockerApi $docker,
        #[Config('project-exports.manager_dockerfile')]
        private string $dockerfile,

    ) {}

    /**
     * @throws ProjectFolderRefused
     */
    public function connect(string $export, string $label): ProjectFolder
    {
        $this->exports->find($export)->getOrThrow(ProjectFolderRefused::unknownExport($export));
        $folder = $this->folder->forExport($export)->optional()->resolve()->getOrCall(fn () => $this->reserve($export, $label));

        if ($folder->isRemoved()) {
            throw ProjectFolderRefused::removed($export);
        }

        $folder->retry();
        $folder->checkAgain();
        $this->jobs->dispatch(new PrepareProjectFolder($folder->id));

        return $folder;
    }

    /**
     * Builds the folder manager's image, so it is ready before a folder is first prepared; an unchanged image comes
     * from the build cache.
     */
    public function buildProjectImage(): void
    {
        $this->docker->buildImage($this->folderImage());
    }

    public function folderImage(): DockerfileImage
    {
        return new DockerfileImage(self::PROJECT_IMAGE, $this->dockerfile);
    }

    private function reserve(string $export, string $label): ProjectFolder
    {
        $project = Project::create("folder-{$export}-".Str::lower(Str::random(6)), $label);

        return $project->createProjectFolder($export);
    }
}
