<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\MoveProjectStorage\MoveProjectStorageCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\MoveFolderIntoVolume;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[Tests(MoveProjectStorageCommand::class)]
final class MoveProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_move_is_written_down_with_its_capacity_and_its_job_queued(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([MoveFolderIntoVolume::class]);

        $this->dispatch(new MoveProjectStorageCommand($project->id, $project->getFolderStorage()->id));

        $operation = $project->allOperations()->firstWhere('type', StorageOperationType::MoveIntoVolume);

        $this->assertGreaterThan(0, $operation->reserved_bytes);
        Bus::assertDispatched(MoveFolderIntoVolume::class);
    }

    public function test_a_folder_an_agent_writes_in_is_moved_later(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);

        $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));

        $this->expectExceptionObject(ProjectRefused::folderBusy());

        $this->dispatch(new MoveProjectStorageCommand($project->id, $project->getFolderStorage()->id));
    }
}
