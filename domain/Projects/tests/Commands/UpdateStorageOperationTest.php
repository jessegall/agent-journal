<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\Attributes\WritesRecords;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\TestedRestoreData;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Events\StorageOperationUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(UpdateStorageOperationCommand::class)]
final class UpdateStorageOperationTest extends EngineTestCase
{
    use SeedsStorage;

    /**
     * The commit.
     */
    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    public function test_progress_is_kept_and_the_same_end_twice_changes_nothing(): void
    {
        [$project, $operationId] = $this->runningOperation();

        $this->recordWork(
            $project->id,
            $operationId,
            StorageOperationStatus::Running,
            StorageStepResultData::nothing(),
        );

        $this->recordWork(
            $project->id,
            $operationId,
            StorageOperationStatus::Done,
            StorageStepResultData::nothing(),
            2,
        );

        $this->recordEvents();

        $this->recordWork(
            $project->id,
            $operationId,
            StorageOperationStatus::Done,
            StorageStepResultData::nothing(),
            2,
        );

        $this->assertNotRaised(StorageOperationUpdated::class);

        $this->assertDatabaseHas('storage_operations', [
            'id' => $operationId,
            'status' => 'done',
            'progress' => 2,
        ]);
    }

    public function test_work_that_ended_otherwise_is_refused(): void
    {
        [$project, $operationId] = $this->runningOperation();

        $this->recordWork($project->id, $operationId, StorageOperationStatus::Failed, StorageStepResultData::nothing());

        $this->expectExceptionObject(ProjectRefused::operationEnded());

        $this->recordWork(
            $project->id,
            $operationId,
            StorageOperationStatus::Done,
            StorageStepResultData::nothing(),
            2,
        );
    }

    public function test_the_prepared_checkout_is_ready_with_where_it_starts(): void
    {
        $checkout = $this->preparingCheckout();

        $this->confirmCheckout($checkout, self::prepared());

        $ready = $checkout->fresh();

        $this->assertSame(ProjectCheckoutStatus::Ready, $ready->status);
        $this->assertSame(self::COMMIT, $ready->start_commit->get());
        $this->assertSame('main', $ready->branch->get());
    }

    public function test_a_late_result_for_files_that_were_replaced_changes_nothing(): void
    {
        $checkout = $this->preparingCheckout();

        $storage = $checkout->project->getStorage($checkout->storage_id);

        $this->replaceFilesUnder($storage);

        $this->confirmCheckout($checkout, self::prepared());

        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->fresh()->status);

        $this->assertDatabaseHas('storage_operations', [
            'id' => $checkout->operation_id,
            'status' => 'done',
        ]);
    }

    public function test_a_backup_keeps_where_it_lies_and_how_its_restore_went(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $fault = __('projects.project_backup_report.restore_damaged');

        $tested = TestedRestoreData::from(['restoreFault' => $fault]);

        $backup = $this->writtenBackup($project, $this->fakeSecrets(), StorageStepResultData::ofTestedRestore($tested));

        $this->assertSame("{$backup->id}.tar.age", $backup->location->get());
        $this->assertSame(BackupDisk::Other, $backup->disk);
        $this->assertFalse($backup->is_restore_tested);
        $this->assertSame($fault, $backup->restore_fault->get());
    }

    /**
     * Where the prepared checkout starts.
     */
    private static function prepared(): PreparedCheckoutData
    {
        return PreparedCheckoutData::from([
            'commit' => self::COMMIT,
            'branch' => 'main',
        ]);
    }

    /**
     * A checkout of the project folder that waits for its result.
     */
    private function preparingCheckout(): ProjectCheckout
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([PrepareProjectCheckout::class]);

        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));

        return $project->getCheckout($created->id);
    }

    /**
     * A project with the work that prepares its volume, still running.
     *
     * @return array{Project, string}
     */
    private function runningOperation(): array
    {
        $this->actor();

        $this->agentsDocker();

        Bus::fake([PrepareProjectVolume::class]);

        $project = $this->projectIn('');

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        return [$project, $project->allOperations()->sole()->id];
    }

    /**
     * Gives the storage another generation, as files replaced while the work ran.
     */
    #[WritesRecords('files replaced under running work happen outside the journal; no command makes that')]
    private function replaceFilesUnder(ProjectStorage $storage): void
    {
        $storage->forceFill(['generation' => '01jz0000000000000000000000'])->save();
    }
}
