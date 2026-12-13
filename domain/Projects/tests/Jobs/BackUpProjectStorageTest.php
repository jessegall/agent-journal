<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

#[Tests(BackUpProjectStorage::class)]
final class BackUpProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    private const string KEY = 'AGE-SECRET-KEY-1TESTKEYTESTKEYTESTKEY';

    public function test_the_backup_is_written_without_network_and_its_key_is_sealed_elsewhere(): void
    {
        $this->actor();

        $secrets = $this->fakeSecrets();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->output = implode("\n", ['key '.self::KEY, "location {$backup->id}.tar.age", 'digest '.str_repeat('a', 64), 'disk other']);

        $this->runJob($project, $backup);

        $stored = ProjectBackup::query()->findOrFail($backup->id);
        $container = $docker->startedContainers[0];

        $this->assertSame("{$backup->id}.tar.age", $stored->location->get());
        $this->assertSame(BackupDisk::Other, $stored->disk);
        $this->assertNotSame(self::KEY, $stored->key_reference->get());
        $this->assertTrue($secrets->holds($stored->key_reference->get()));
        $this->assertTrue($container->isOffline);
        $this->assertTrue($container->mounts[0]->isReadOnly);
        $this->assertFalse($container->mounts[1]->isReadOnly);
    }

    public function test_the_backup_waits_while_an_agent_writes_in_the_folder(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folderId = Project::query()->findOrFail($project->id)->getFolderStorage()->id;
        $lockData = CreateStorageLockData::from(['holderName' => 'Ada']);

        $this->dispatch(new CreateStorageLockCommand($project->id, $folderId, $this->newActor()->getKey(), $lockData));

        [, $backup] = $this->startedBackupOf($project);
        $docker = $this->agentsDocker();

        $this->runJob($project, $backup);

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);

        $this->assertSame(StorageOperationStatus::Running, $operation->status);
        $this->assertSame(StorageWorkWaiting::forWriter('Ada')->getMessage(), $operation->outcome);
        $this->assertSame([], $docker->startedContainers);
    }

    public function test_no_agent_starts_writing_in_the_folder_while_its_backup_is_made(): void
    {
        $this->actor();

        [$project] = $this->startedBackup();
        $folderId = Project::query()->findOrFail($project->id)->getFolderStorage()->id;
        $lockData = CreateStorageLockData::from(['holderName' => 'Ada']);

        $this->expectExceptionObject(ProjectRefused::backupRunning());

        $this->dispatch(new CreateStorageLockCommand($project->id, $folderId, $this->newActor()->getKey(), $lockData));
    }

    public function test_a_git_lfs_pointer_is_named_and_the_backup_refused(): void
    {
        $this->actor();

        [$project, $backup] = $this->startedBackup();
        $docker = $this->agentsDocker();

        $docker->output = 'refused lfs assets/video.mp4';

        $this->runJob($project, $backup);

        $operation = Project::query()->findOrFail($project->id)->getOperation($backup->operation_id);

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame(ProjectRefused::backupLfs('assets/video.mp4')->getMessage(), $operation->outcome);
        $this->assertTrue(ProjectBackup::query()->findOrFail($backup->id)->location->isEmpty());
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

    /**
     * The words the backup script printed for the folder.
     *
     * @return list<string>
     */
    private function scriptPrints(string $folder): array
    {
        $script = base_path('domain/Projects/resources/backup/backup.sh');
        $environment = [
            'SOURCE' => $folder,
            'BACKUPS' => sys_get_temp_dir(),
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
     * @return array{0: Project, 1: ProjectBackup}
     */
    private function startedBackupOf(Project $project): array
    {
        Bus::fake([BackUpProjectStorage::class]);

        $created = $this->dispatch(new CreateProjectBackupCommand($project->id));

        return [$project, ProjectBackup::query()->findOrFail($created->id)];
    }

    /**
     * Runs the job of the backup's operation.
     */
    private function runJob(Project $project, ProjectBackup $backup): void
    {
        $job = new BackUpProjectStorage($project->id, $backup->operation_id);

        $job->handle($this->app->make(CommandBus::class));
    }
}
