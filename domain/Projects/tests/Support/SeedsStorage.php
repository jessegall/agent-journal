<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\ProjectsApi;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;

/**
 * Seeds projects with files, and the Docker that holds them.
 */
trait SeedsStorage
{
    /**
     * A project whose files are in the folder.
     */
    private function projectIn(string $folder): Project
    {
        $projects = $this->domain(ProjectsApi::class);
        $created = $projects->create(CreateProjectData::from(['name' => 'Atlas', 'folder' => $folder]));

        return $projects->findOrFail($created->id);
    }

    /**
     * A folder of the project that waits for access.
     */
    private function waitingFolder(Project $project, string $folder): ProjectStorage
    {
        $this->dispatch(new RequestFolderAccessCommand($project->id, RequestFolderAccessData::from(['folder' => $folder])));

        return $project->allStorages()->sole();
    }

    /**
     * A project whose folder in the shared projects folder was checked and found ready, on the agents' Docker; the work that
     * prepares a checkout waits.
     */
    private function readyProject(string $folder = '/projects/atlas'): Project
    {
        config(['journal.projects.host_folder' => '/projects']);

        Bus::fake([
            InspectFolder::class,
            PrepareProjectCheckout::class,
        ]);

        $this->agentsDocker();

        $project = $this->projectIn($folder);

        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($project->id));

        return $project->fresh();
    }

    /**
     * The agents' Docker, whose disk has 42 of its 200 GB free.
     */
    private function agentsDocker(): SeenDocker
    {
        $docker = new SeenDocker();

        $docker->output = "Filesystem 1024-blocks Used Available Capacity Mounted on\n/dev/vda1 209715200 165675008 44040192 79% /files\n";

        $this->app->instance(DockerService::class, $docker);

        return $docker;
    }

    /**
     * A volume of this installation with more labels.
     *
     * @param  array<string, string>  $labels
     * @return VolumeInspection
     */
    private function volumeOfInstallation(string $name, array $labels = []): VolumeInspection
    {
        $installation = $this->app->make(InstallationId::class)->value();

        return new VolumeInspection($name, '2026-12-09T09:24:16Z', [
            'journal.installation' => $installation,
            ...$labels,
        ]);
    }

    /**
     * The id of this installation.
     */
    private function installationId(): string
    {
        return $this->app->make(InstallationId::class)->value();
    }

    /**
     * A folder of its own for the files the journal and the folder access script share, named in the settings.
     */
    private function exportsFolder(): string
    {
        $folder = sys_get_temp_dir().'/exports-'.Str::random(8);

        mkdir($folder);

        config([
            'project-exports.asked' => "{$folder}/asked.list",
            'project-exports.list' => "{$folder}/bound.list",
            'project-exports.refusal' => "{$folder}/refusal.txt",
            'project-exports.status' => "{$folder}/status",
        ]);

        return $folder;
    }
}
