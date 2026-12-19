<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\TestedRestoreData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\StorageOperationResource;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Bus;

#[CommandTest(RestoreProjectBackupCommand::class)]
final class RestoreProjectBackupTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_backup_is_restored_into_a_new_volume_beside_the_current_files(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $this->fakeSecrets());
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();

        $operation = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));
        $restored = $project->getStorage($this->storageIdOf($project, $operation));

        $this->assertSame(StorageOperationType::Restore, $operation->type);
        $this->assertSame(StorageType::Volume, $restored->type);
        $this->assertSame(VolumePurpose::Restore, $restored->purpose);
        $this->assertNotSame($folder->id, $restored->id);
        $this->assertSame(ProjectStorageStatus::Ready, $folder->fresh()->status);
        Bus::assertDispatched(RestoreBackupIntoVolume::class, static fn (RestoreBackupIntoVolume $job): bool => $job->operationId === $operation->id);
    }

    public function test_a_backup_of_another_project_is_refused_and_reserves_nothing(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $other = $this->readyProject('/projects/other');
        $backup = $this->writtenBackup($other, $this->fakeSecrets());

        try {
            $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));

            $this->fail('A backup of another project was restored.');
        } catch (ModelNotFoundException) {
            $this->assertCount(1, Project::query()->findOrFail($project->id)->allStorages());
            $this->assertSame(0, Project::query()->findOrFail($project->id)->countRunningOperations());
        }
    }

    public function test_the_same_request_twice_gives_the_restore_that_goes_on(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $this->fakeSecrets());

        $first = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));
        $second = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));

        $this->assertSame($first->id, $second->id);
        $this->assertCount(2, Project::query()->findOrFail($project->id)->allStorages());
    }

    public function test_a_backup_that_was_not_written_is_refused(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake();

        $backup = $this->dispatch(new CreateProjectBackupCommand($project->id));

        $this->expectExceptionObject(ProjectRefused::backupUnsaved());

        $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));
    }

    public function test_a_backup_that_did_not_come_back_whole_when_tested_is_refused(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $fault = __('projects.project_backup_report.restore_damaged');

        $tested = TestedRestoreData::from([
            'isRestoreTested' => false,
            'restoreFault' => $fault,
        ]);

        $backup = $this->writtenBackup($project, $this->fakeSecrets(), StorageStepResultData::ofTestedRestore($tested));

        $this->expectExceptionObject(ProjectRefused::backupDamaged());

        $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));
    }

    public function test_a_restore_on_a_disk_without_the_capacity_is_refused(): void
    {
        config(['journal.projects.volume_bytes' => 50 * 1024 ** 3]);

        $this->actor();

        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $this->fakeSecrets());

        $this->expectExceptionObject(ProjectRefused::diskFull(50 * 1024 ** 3 - 44040192 * 1024));

        $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));
    }

    /**
     * The storage the restore fills.
     */
    private function storageIdOf(Project $project, StorageOperationResource $operation): string
    {
        return Project::query()->findOrFail($project->id)->getOperation($operation->id)->storage_id;
    }
}
