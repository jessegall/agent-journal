<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\StorageOperationResource;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

#[Tests(RestoreBackupIntoVolume::class)]
final class RestoreBackupIntoVolumeTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_backup_is_unpacked_into_its_volume_while_an_agent_writes_in_the_current_folder(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();
        $data = CreateStorageLockData::from(['holderName' => 'Ada']);
        $backup = $this->writtenBackup($project, $this->fakeSecrets());

        $docker = $this->agentsDocker();
        $operation = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));

        $this->dispatch(new CreateStorageLockCommand($project->id, $folder->id, $this->newActor()->getKey(), $data));

        $docker->output = 'restore unpacked';

        $this->runJob($project, $operation);

        $restored = Project::query()->findOrFail($project->id)->getStorage($this->storageIdOf($project, $operation));
        $restore = end($docker->startedContainers);

        $this->assertSame(ProjectStorageStatus::Ready, $restored->status);
        $this->assertSame($restored->location, $restored->volume->get()->name);
        $this->assertTrue($restore->isOffline);
        $this->assertSame(str_repeat('a', 64), $restore->environment->valueOf('DIGEST')->get());
        $this->assertFalse($restore->environment->has('SOURCE'));
        $this->assertSame($restored->location, $restore->mounts[1]->source->get());
        $this->assertSame(ProjectStorageStatus::Ready, $folder->fresh()->status);
    }

    public function test_the_restore_script_gives_the_files_to_the_agents_user_unless_it_only_tests(): void
    {
        $folder = sys_get_temp_dir().'/restore-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/source");
        File::ensureDirectoryExists("{$folder}/restored");
        File::ensureDirectoryExists("{$folder}/programs");

        File::put("{$folder}/source/notes.md", 'Notes.');
        File::put("{$folder}/programs/age", "#!/bin/sh\ncat \"\$4\"\n");

        File::chmod("{$folder}/programs/age", 0755);

        Process::run(['tar', '-C', "{$folder}/source", '-cf', "{$folder}/backup", '.'])->throw();

        $environment = [
            'BACKUP' => "{$folder}/backup",
            'DIGEST' => hash_file('sha256', "{$folder}/backup"),
            'KEY' => 'key',
            'RESTORE' => "{$folder}/restored",
            'AGENT_OWNER' => '10001:10001',
            'PATH' => "{$folder}/programs:".getenv('PATH'),
        ];

        $script = base_path('domain/Projects/resources/backup/restore.sh');

        $tested = Process::env([
            ...$environment,
            'SOURCE' => "{$folder}/source",
        ])->run(['sh', $script])->throw();

        $this->assertSame(['restore', 'equal'], explode(' ', trim($tested->output())));

        $used = Process::env($environment)->run(['sh', $script])->throw();

        $this->assertSame(['restore', 'unpacked'], explode(' ', trim($used->output())));
        $this->assertSame(10001, fileowner("{$folder}/restored/notes.md"));
    }

    public function test_a_damaged_backup_fails_the_restore_with_the_reason(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $this->fakeSecrets());

        $docker = $this->agentsDocker();
        $operation = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));

        $docker->output = 'restore damaged';

        $this->runJob($project, $operation);

        $ended = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageOperationStatus::Failed, $ended->status);
        $this->assertSame(ProjectRefused::backupDamaged()->getMessage(), $ended->outcome->get());
    }

    public function test_a_backup_whose_key_cannot_be_read_is_not_restored(): void
    {
        $this->actor();

        $secrets = $this->fakeSecrets();
        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $secrets);

        $docker = $this->agentsDocker();
        $operation = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));
        $startedBefore = count($docker->startedContainers);

        $secrets->erase($backup->key_reference->get());

        $this->runJob($project, $operation);

        $ended = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageOperationStatus::Failed, $ended->status);
        $this->assertSame(__('projects.refused.restore_key_missing'), $ended->outcome->get());
        $this->assertCount($startedBefore, $docker->startedContainers);
    }

    /**
     * Runs the job of the restore's operation.
     */
    private function runJob(Project $project, StorageOperationResource $operation): void
    {
        $job = new RestoreBackupIntoVolume($project->id, $operation->id);

        $job->handle($this->app->make(CommandBus::class));
    }

    /**
     * The storage the restore fills.
     */
    private function storageIdOf(Project $project, StorageOperationResource $operation): string
    {
        return Project::query()->findOrFail($project->id)->getOperation($operation->id)->storage_id;
    }
}
