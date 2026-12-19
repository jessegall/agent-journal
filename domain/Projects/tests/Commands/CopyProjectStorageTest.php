<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CopyProjectStorage\CopyProjectStorageCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\CopyFilesIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(CopyProjectStorageCommand::class)]
final class CopyProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_current_files_are_copied_into_a_new_volume_the_project_does_not_use_yet(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();

        Bus::fake([CopyFilesIntoVolume::class]);

        $copied = $this->dispatch(new CopyProjectStorageCommand($project->id));
        $operation = Project::query()->findOrFail($project->id)->getOperation($copied->id);
        $target = $project->getStorage($operation->storage_id);

        $this->assertSame(StorageOperationType::Copy, $operation->type);
        $this->assertSame($folder->id, $operation->source_id->get());
        $this->assertSame(StoragePurpose::Move, $target->purpose);
        $this->assertSame($folder->id, Project::query()->findOrFail($project->id)->checkoutSource()->id);
        Bus::assertDispatched(CopyFilesIntoVolume::class);
    }

    public function test_files_an_agent_writes_in_now_are_not_copied(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();
        $data = CreateStorageLockData::from(['holderName' => 'Ada']);

        $this->dispatch(
            new CreateStorageLockCommand($project->id, $folder->id, $this->newActor()->getKey(), $data),
        );

        $this->expectExceptionObject(ProjectRefused::folderLockedBy('Ada'));

        $this->dispatch(new CopyProjectStorageCommand($project->id));
    }
}
