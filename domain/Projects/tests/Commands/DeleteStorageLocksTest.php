<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(DeleteStorageLocksCommand::class)]
final class DeleteStorageLocksTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_actor_gives_back_its_folders_and_a_second_writer_keeps_its_lock(): void
    {
        $this->actor();

        $atlas = $this->readyProject();
        $beacon = $this->readyProject('/projects/beacon');
        $writerId = $this->newActor()->getKey();
        $secondWriterId = $this->newActor()->getKey();
        $data = CreateStorageLockData::from(['holderName' => 'Ada']);

        $this->dispatch(new CreateStorageLockCommand($atlas->id, $atlas->getFolderStorage()->id, $writerId, $data));
        $this->dispatch(new CreateStorageLockCommand($beacon->id, $beacon->getFolderStorage()->id, $secondWriterId, $data));

        $deleted = $this->dispatch(new DeleteStorageLocksCommand($writerId));

        $this->assertCount(1, $deleted);
        $this->assertDatabaseMissing('storage_locks', ['actor_id' => $writerId]);
        $this->assertDatabaseHas('storage_locks', ['actor_id' => $secondWriterId]);
    }
}
