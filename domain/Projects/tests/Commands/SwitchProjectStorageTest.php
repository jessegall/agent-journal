<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Commands\SwitchProjectStorage\SwitchProjectStorageCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Events\ProjectStorageSwitched;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use PhpOption\None;

#[CommandTest(SwitchProjectStorageCommand::class)]
final class SwitchProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_restored_files_become_current_and_the_old_ones_stay_while_agents_start_anew(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();

        $restored = $this->restoredStorage($project);

        $this->agentsDocker();

        Bus::fake([PrepareProjectCheckout::class]);

        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);
        $checkout = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data, None::create()));

        $this->recordEvents();

        $this->dispatch(new SwitchProjectStorageCommand($project->id, $restored->id));

        $this->assertSame(VolumePurpose::Repository, $restored->fresh()->purpose);
        $this->assertSame(VolumePurpose::Previous, $folder->fresh()->purpose);
        $this->assertSame($restored->id, Project::query()->findOrFail($project->id)->checkoutSource()->id);
        $this->assertSame(ProjectCheckoutStatus::Ended, $project->getCheckout($checkout->id)->status);
        $this->assertRaised(ProjectStorageSwitched::class);
    }

    public function test_a_project_whose_folder_agents_cannot_reach_switches_to_its_restored_files(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();
        $restored = $this->restoredStorage($project);

        $missing = StorageInspectionData::from([
            'storageId' => $folder->id,
            'generation' => $folder->fresh()->generation,
            'status' => ProjectStorageStatus::Missing,
            'freeBytes' => None::create(),
            'totalBytes' => None::create(),
        ]);

        $this->dispatch(new RecordStorageInspectionCommand($project->id, RecordStorageInspectionData::from([
            'inspections' => [
                $missing,
            ],
        ])));

        $this->dispatch(new SwitchProjectStorageCommand($project->id, $restored->id));

        $this->assertSame($restored->id, Project::query()->findOrFail($project->id)->checkoutSource()->id);
    }

    public function test_an_agent_that_still_writes_in_the_current_files_keeps_them(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();
        $restored = $this->restoredStorage($project);
        $data = CreateStorageLockData::from(['holderName' => 'Ada']);

        $this->dispatch(
            new CreateStorageLockCommand($project->id, $folder->id, $this->newActor()->getKey(), $data),
        );

        $this->expectExceptionObject(ProjectRefused::folderLockedBy('Ada'));

        $this->dispatch(new SwitchProjectStorageCommand($project->id, $restored->id));
    }

    public function test_an_agent_s_separate_copy_never_becomes_the_project_s_files(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $copy = $this->readyCopy($project, $this->agentsDocker());

        $this->expectExceptionObject(ProjectRefused::storageNotSwitchable());

        $this->dispatch(new SwitchProjectStorageCommand($project->id, $copy->id));
    }

    /**
     * A backup of the project restored beside its files, ready.
     */
    private function restoredStorage(Project $project): ProjectStorage
    {
        $backup = $this->writtenBackup($project, $this->fakeSecrets());
        $docker = $this->agentsDocker();
        $operation = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));
        $job = new RestoreBackupIntoVolume($project->id, $operation->id);

        $docker->output = 'restore unpacked';

        $job->handle($this->app->make(CommandBus::class));

        $stored = Project::query()->findOrFail($project->id);

        return $stored->getStorage($stored->getOperation($operation->id)->storage_id);
    }
}
