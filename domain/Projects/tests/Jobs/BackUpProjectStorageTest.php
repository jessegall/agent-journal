<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Settings\InstallationId;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Dto\ProjectBackupReport;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BackUpProjectStorage::class)]
final class BackUpProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    /**
     * An error Docker gave that nobody foresaw.
     */
    private const string DOCKER_ERROR = 'Docker answered 400';

    private const string KEY = 'AGE-SECRET-KEY-1TESTKEYTESTKEYTESTKEY';

    public function test_the_backup_is_written_without_network_and_its_key_is_sealed_elsewhere(): void
    {
        $this->actor();

        $secrets = $this->fakeSecrets();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->output = implode("\n", [
            'key '.self::KEY,
            "location {$backup->id}.tar.age",
            'digest '.str_repeat('a', 64),
            'disk other',
        ]);

        $this->runJob($project, $backup);

        $stored = $project->getBackup($backup->id);
        $container = $docker->startedContainers[0];

        $this->assertSame("{$backup->id}.tar.age", $stored->location->get());
        $this->assertSame(BackupDisk::Other, $stored->disk);
        $this->assertNotSame(self::KEY, $stored->key_reference->get());
        $this->assertTrue($secrets->holds($stored->key_reference->get()));
        $this->assertTrue($container->isOffline);
        $this->assertTrue($container->mounts[0]->isReadOnly);
        $this->assertFalse($container->mounts[1]->isReadOnly);
    }

    public function test_the_backup_is_restored_once_into_a_new_volume_that_goes_afterwards_and_shows_tested(): void
    {
        $this->actor();

        $this->fakeSecrets();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->containerOutputs = [$this->writtenBackupOf($backup, BackupDisk::Same), 'restore equal'];

        $this->runJob($project, $backup);

        $stored = $project->getBackup($backup->id);
        $restore = $docker->startedContainers[1];

        $this->assertTrue($stored->is_restore_tested);
        $this->assertTrue($stored->restore_fault->isEmpty());
        $this->assertSame(BackupDisk::Same, $stored->disk);
        $this->assertTrue($restore->isOffline);
        $this->assertSame(self::KEY, $restore->environment->valueOf('KEY')->get());
        $this->assertSame([$restore->mounts[1]->source->get()], $docker->removedVolumes);
        $this->assertSame([], $docker->volumes);
    }

    public function test_a_backup_that_comes_back_different_or_damaged_is_kept_and_says_why(): void
    {
        $this->actor();

        $this->fakeSecrets();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->containerOutputs = [
            $this->writtenBackupOf($backup, BackupDisk::Unknown),
            'restore differs src/app.php',
        ];

        $this->runJob($project, $backup);

        $stored = $project->getBackup($backup->id);
        $differs = ProjectBackupReport::fromPrinted('restore differs src/app.php')->restoreFault()->get();
        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);

        $this->assertFalse($stored->is_restore_tested);
        $this->assertSame($differs, $stored->restore_fault->get());
        $this->assertSame("{$backup->id}.tar.age", $stored->location->get());
        $this->assertSame(BackupDisk::Unknown, $stored->disk);
        $this->assertSame(StorageOperationStatus::Done, $operation->status);
        $this->assertNotSame($differs, ProjectBackupReport::fromPrinted('restore damaged')->restoreFault()->get());
    }

    public function test_a_backup_whose_key_cannot_be_read_is_kept_untested(): void
    {
        $this->actor();

        $secrets = $this->fakeSecrets();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->containerOutputs = [$this->writtenBackupOf($backup, BackupDisk::Other)];

        $this->runJobStoppedAtRestore($project, $backup, $docker);

        $stored = $project->getBackup($backup->id);

        $secrets->erase($stored->key_reference->get());

        $this->runJob($project, $backup);

        $stored->refresh();

        $this->assertFalse($stored->is_restore_tested);
        $this->assertSame(__('projects.back_up_project_storage.restore_key_missing'), $stored->restore_fault->get());
        $this->assertCount(1, $docker->startedContainers);
    }

    public function test_a_restore_test_that_stopped_halfway_runs_again_and_still_deletes_its_volume(): void
    {
        $this->actor();

        $this->fakeSecrets();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->containerOutputs = [$this->writtenBackupOf($backup, BackupDisk::Other)];

        $this->runJobStoppedAtRestore($project, $backup, $docker);

        $docker->output = 'restore equal';

        $this->runJob($project, $backup);

        $stored = $project->getBackup($backup->id);

        $this->assertTrue($stored->is_restore_tested);
        $this->assertTrue($stored->restore_fault->isEmpty());
        $this->assertCount(2, $docker->removedVolumes);
        $this->assertSame([], $docker->volumes);
    }

    public function test_the_backup_waits_while_an_agent_writes_in_the_folder(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $storageId = Project::query()->findOrFail($project->id)->getFolderStorage()->id;
        $data = CreateStorageLockData::new('Ada');

        $this->dispatch(new CreateStorageLockCommand($project->id, $storageId, $this->newActor()->actorId(), $data));

        [, $backup] = $this->startedBackupOf($project);
        $docker = $this->agentsDocker();

        $this->runJob($project, $backup);

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);

        $this->assertSame(StorageOperationStatus::Running, $operation->status);
        $this->assertSame(StorageWorkWaiting::forWriter('Ada')->getMessage(), $operation->outcome->get());
        $this->assertSame([], $docker->startedContainers);
    }

    public function test_no_agent_starts_writing_in_the_folder_while_its_backup_is_made(): void
    {
        $this->actor();

        [$project] = $this->startedBackup();
        $storageId = Project::query()->findOrFail($project->id)->getFolderStorage()->id;
        $data = CreateStorageLockData::new('Ada');

        $this->expectExceptionObject(ProjectRefused::backupRunning());

        $this->dispatch(new CreateStorageLockCommand($project->id, $storageId, $this->newActor()->actorId(), $data));
    }

    public function test_a_backup_that_breaks_off_on_an_unforeseen_error_goes_on_later_and_says_so(): void
    {
        $this->actor();

        [$project, $backup] = $this->startedBackup();

        $job = new BackUpProjectStorage($project->id, $backup->operation_id);

        $job->failed(new RuntimeException(self::DOCKER_ERROR));

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);

        $this->assertSame(StorageOperationStatus::Running, $operation->status);
        $this->assertSame(__('projects.storage_job.trying_again'), $operation->outcome->get());
    }

    public function test_a_backup_that_breaks_off_on_every_try_ends_failed_with_the_error(): void
    {
        $this->actor();

        [$project, $backup] = $this->startedBackup();

        $job = new BackUpProjectStorage($project->id, $backup->operation_id);

        foreach (range(1, StorageOperation::FAILED_TRY_LIMIT) as $try) {
            $job->failed(new RuntimeException(self::DOCKER_ERROR));
        }

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);
        $gaveUp = __('projects.storage_job.gave_up', ['error' => self::DOCKER_ERROR]);

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame($gaveUp, $operation->outcome->get());
    }

    public function test_a_backup_that_breaks_off_once_and_then_succeeds_ends_done(): void
    {
        $this->actor();

        $this->fakeSecrets();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->containerOutputs = [$this->writtenBackupOf($backup, BackupDisk::Unknown), 'restore matches'];

        new BackUpProjectStorage($project->id, $backup->operation_id)->failed(new RuntimeException(self::DOCKER_ERROR));

        $this->runJob($project, $backup);

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);

        $this->assertSame(StorageOperationStatus::Done, $operation->status);
    }

    public function test_a_git_lfs_pointer_is_named_and_the_backup_refused_keeping_the_step_it_got_through(): void
    {
        $this->actor();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->output = 'refused lfs assets/video.mp4';

        $this->runJob($project, $backup);

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame(ProjectRefused::backupLfs('assets/video.mp4')->getMessage(), $operation->outcome->get());
        $this->assertTrue($project->getBackup($backup->id)->location->isEmpty());
        $this->assertSame(1, $operation->progress);
    }

    public function test_a_backups_folder_the_journal_cannot_write_says_so(): void
    {
        $this->actor();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->output = 'refused unwritable';

        $this->runJob($project, $backup);

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame(ProjectRefused::backupFolderUnwritable()->getMessage(), $operation->outcome->get());
    }

    public function test_the_script_names_a_backups_folder_it_cannot_write(): void
    {
        $folder = sys_get_temp_dir().'/backup-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $this->assertSame(['refused', 'unwritable'], $this->scriptPrints($folder, "{$folder}/no-backups-here"));
    }

    public function test_the_script_names_an_lfs_pointer_and_a_submodule_kept_elsewhere(): void
    {
        $folder = sys_get_temp_dir().'/backup-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/assets");
        File::ensureDirectoryExists("{$folder}/vendor/lib");

        File::put("{$folder}/assets/video.mp4", "version https://git-lfs.github.com/spec/v1\noid sha256:abc\n");

        $this->assertSame(['refused', 'lfs', 'assets/video.mp4'], $this->scriptPrints($folder));

        File::delete("{$folder}/assets/video.mp4");

        File::put("{$folder}/vendor/lib/.git", "gitdir: /elsewhere/modules/lib\n");

        $this->assertSame(['refused', 'submodule', 'vendor/lib'], $this->scriptPrints($folder));
    }

    public function test_a_backup_the_queue_stops_says_so_without_the_name_of_its_job(): void
    {
        $this->actor();

        [$project, $backup] = $this->startedBackup();

        $job = new BackUpProjectStorage($project->id, $backup->operation_id);
        $stopped = new TimeoutExceededException(BackUpProjectStorage::class.' has timed out.');

        foreach (range(1, StorageOperation::FAILED_TRY_LIMIT) as $try) {
            $job->failed($stopped);
        }

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);
        $gaveUp = __('projects.storage_job.gave_up', ['error' => __('projects.storage_job.cut_off')]);

        $this->assertSame($gaveUp, $operation->outcome->get());
    }

    public function test_writing_a_backup_and_testing_it_fit_in_the_time_of_one_job(): void
    {
        $job = new BackUpProjectStorage('project', 'operation');

        $this->assertGreaterThan(2 * 3600, $job->timeout);
        $this->assertGreaterThan($job->timeout, config('queue.connections.long.retry_after'));
    }

    /**
     * The words the backup script printed for the folder.
     *
     * @param  string  $folder
     * @param  string  $backups
     * @return list<string>
     */
    private function scriptPrints(string $folder, string $backups = ''): array
    {
        $script = base_path('domain/Projects/resources/backup/backup.sh');

        $environment = [
            'SOURCE' => $folder,
            'BACKUPS' => $backups === '' ? sys_get_temp_dir() : $backups,
            'NAME' => 'test',
        ];

        $printed = Process::env($environment)->run(['sh', $script])->throw()->output();

        return explode(' ', trim($printed));
    }

    /**
     * A ready project with a backup started, its job held back.
     *
     * @return array{0: Project, 1: ProjectBackup}
     */
    private function startedBackup(): array
    {
        return $this->startedBackupOf($this->readyProject());
    }

    /**
     * The project with a backup started, its job held back.
     *
     * @param  Project  $project
     * @return array{0: Project, 1: ProjectBackup}
     */
    private function startedBackupOf(Project $project): array
    {
        Bus::fake([BackUpProjectStorage::class]);

        $created = $this->dispatch(new CreateProjectBackupCommand($project->id));

        return [$project, $project->getBackup($created->id)];
    }

    /**
     * What the backup script prints once it wrote the backup.
     */
    private function writtenBackupOf(ProjectBackup $backup, BackupDisk $disk): string
    {
        return implode("\n", [
            'key '.self::KEY,
            "location {$backup->id}.tar.age",
            'digest '.str_repeat('a', 64),
            "disk {$disk->value}",
        ]);
    }

    /**
     * Runs the job until its restore container cannot start, so it stops with the backup written and the restore left.
     */
    private function runJobStoppedAtRestore(Project $project, ProjectBackup $backup, SeenDocker $docker): void
    {
        $installationId = $this->app->make(InstallationId::class)->value();

        $docker->missingSources = ["journal-{$installationId}-{$backup->storage_id}-{$backup->id}"];

        try {
            $this->runJob($project, $backup);
        } catch (RequestException) {
            $docker->missingSources = [];
        }
    }

    /**
     * Runs the job of the backup's operation.
     */
    private function runJob(Project $project, ProjectBackup $backup): void
    {
        $job = new BackUpProjectStorage($project->id, $backup->operation_id);

        $this->app->call($job->handle(...));
    }
}
