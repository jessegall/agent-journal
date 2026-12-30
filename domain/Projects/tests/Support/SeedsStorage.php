<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Options\Option;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\WrittenBackupData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ImportStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Jobs\InspectStorageContents;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\ProjectFilters;
use Domain\Projects\Resources\StorageOperationResource;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\FakeSecretStorage;

/**
 * Seeds projects with files, and the Docker that holds them.
 */
trait SeedsStorage
{
    use EndsStorageWork;

    /**
     * How far one try of an import came, as other domains read it.
     */
    private function importStatusOf(StorageOperationResource $fill): ImportStatus
    {
        $filters = ProjectFilters::all()->only($fill->projectId)->withImports();

        return $this->domain(ProjectsApi::class)->findFirst($filters)->get()->importStatusOf($fill->id);
    }

    /**
     * A project whose files are in the folder; a blank folder makes a project without one.
     */
    private function projectIn(string $folder): Project
    {
        $given = Option::fromValue($folder);
        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas', folder: $given)));

        return Project::query()->findOrFail($created->id);
    }

    /**
     * A project without files whose remote has its history, so a folder made for it starts no repository of its own.
     */
    private function projectWithRemote(): Project
    {
        $project = $this->projectIn('');
        $remote = UpdateProjectData::withRemote('https://github.com/octo-test/atlas.git');

        $this->dispatch(new UpdateProjectCommand($project->id, $remote));

        return $project->fresh();
    }

    /**
     * A folder of the project that waits for access.
     */
    private function waitingFolder(Project $project, string $folder): ProjectStorage
    {
        $this->dispatch(
            new RequestFolderAccessCommand($project->id, RequestFolderAccessData::new($folder)),
        );

        return $project->allStorages()->sole();
    }

    /**
     * A volume of the project whose work failed, so it was never checked and nothing goes on in it.
     */
    private function volumeStorage(Project $project): ProjectStorage
    {
        Bus::fake([PrepareProjectVolume::class]);

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        $work = $project->getPreparingOperation();

        $this->recordWork($project->id, $work->id, StorageOperationStatus::Failed, StorageStepResultData::nothing());

        return $project->getStorage($work->storage_id);
    }

    /**
     * A project whose folder in the shared projects folder was checked and found ready, on the agents' Docker; the work that
     * prepares a checkout waits.
     */
    private function readyProject(string $folder = '/projects/atlas'): Project
    {
        config(['projects.host_folder' => '/projects']);

        Bus::fake([InspectFolder::class, PrepareProjectCheckout::class]);

        $this->agentsDocker();

        $project = $this->projectIn($folder);

        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($project->id));

        return $project->fresh();
    }

    /**
     * Records what Docker now reports each storage of the project holds, as the queued inspection does.
     */
    private function inspectFiles(Project $project): void
    {
        foreach (Project::query()->findOrFail($project->id)->allStorages() as $storage) {
            $this->app->call(new InspectStorageContents($project->id, $storage->id)->handle(...));
        }
    }

    /**
     * Writes down that the storage was checked and found ready.
     */
    private function recordReady(ProjectStorage $storage): void
    {
        $ready = StorageInspectionData::from([
            'storageId' => $storage->id,
            'generation' => $storage->generation,
            'status' => ProjectStorageStatus::Ready,
        ]);

        $data = RecordStorageInspectionData::new([$ready]);

        $this->dispatch(new RecordStorageInspectionCommand($storage->project_id, $data));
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
     * A separate copy of the project for the acting actor, or a worktree of it, made in its volume of the Docker and ready.
     */
    private function readyCopy(
        Project $project,
        SeenDocker $docker,
        FolderMode $mode = FolderMode::SeparateCopy,
    ): ProjectStorage {
        Bus::fake([PrepareProjectCheckout::class]);

        $data = CreateProjectCheckoutData::new($mode);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));
        $checkout = $project->getCheckout($created->id);
        $job = new PrepareProjectCheckout($project->id, $checkout->operation_id);

        $docker->output = "commit 0123456789abcdef0123456789abcdef01234567\nbranch journal/copy\n";

        $this->app->call($job->handle(...));

        $docker->output = '';

        return Project::query()->findOrFail($project->id)->getStorage($checkout->storage_id);
    }

    /**
     * A backup of the project's folder that was written and ended, its key sealed in the secrets; its restore was not tested
     * unless a result of that is given.
     */
    private function writtenBackup(
        Project $project,
        FakeSecretStorage $secrets,
        StorageStepResultData|null $lastResult = null,
    ): ProjectBackup {
        Bus::fake([BackUpProjectStorage::class, RestoreBackupIntoVolume::class]);

        $created = $this->dispatch(new CreateProjectBackupCommand($project->id));

        $written = WrittenBackupData::from([
            'location' => "{$created->id}.tar.age",
            'digest' => str_repeat('a', 64),
            'keyReference' => $secrets->seal('AGE-SECRET-KEY-1TESTKEYTESTKEYTESTKEY', "project:{$project->id}"),
            'disk' => BackupDisk::Other,
        ]);

        $backup = $project->getBackup($created->id);
        $writing = StorageStepResultData::ofWrittenBackup($written);
        $ending = $lastResult ?? StorageStepResultData::nothing();

        $this->recordWork($project->id, $backup->operation_id, StorageOperationStatus::Running, $writing, 2);
        $this->recordWork($project->id, $backup->operation_id, StorageOperationStatus::Done, $ending, 3);

        return $project->getBackup($created->id);
    }

    /**
     * A volume of this installation with more labels.
     *
     * @param  string  $name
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
        return $this->installation()->id;
    }

    /**
     * This installation.
     */
    private function installation(): Installation
    {
        return Installation::of($this->app->make(InstallationId::class));
    }

    /**
     * A folder of its own for the files the journal and the folder access script share, named in the settings.
     */
    private function exportsFolder(): string
    {
        $folder = sys_get_temp_dir().'/exports-'.Str::random(8);

        mkdir($folder);

        config([
            'projects.folder_access.requests' => $folder,
            'projects.folder_access.list' => "{$folder}/bound.list",
            'projects.folder_access.refusal' => "{$folder}/refusal.txt",
            'projects.folder_access.status' => "{$folder}/status",
            'projects.folder_access.reports' => $folder,
            'projects.folder_access.unconfirmed' => "{$folder}/unconfirmed",
        ]);

        return $folder;
    }
}
