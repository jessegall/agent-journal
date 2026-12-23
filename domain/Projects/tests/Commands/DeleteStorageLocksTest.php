<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteStorageLocksCommand::class)]
final class DeleteStorageLocksTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_actor_gives_back_its_folders_and_a_second_writer_keeps_its_lock(): void
    {
        $this->actor();

        $atlas = $this->readyProject();
        $beacon = $this->readyProject('/projects/beacon');
        $writerActorId = $this->newActor()->actorId();
        $secondActorId = $this->newActor()->actorId();
        $data = CreateStorageLockData::new('Ada');

        $this->dispatch(
            new CreateStorageLockCommand($atlas->id, $atlas->getFolderStorage()->id, $writerActorId, $data),
        );

        $this->dispatch(
            new CreateStorageLockCommand($beacon->id, $beacon->getFolderStorage()->id, $secondActorId, $data),
        );

        $deleted = $this->dispatch(new DeleteStorageLocksCommand($writerActorId));

        $this->assertCount(1, $deleted);
        $this->assertDatabaseMissing('storage_locks', ['actor_id' => $writerActorId]);
        $this->assertDatabaseHas('storage_locks', ['actor_id' => $secondActorId]);
    }

    public function test_an_actor_that_started_work_again_keeps_its_folder(): void
    {
        $actor = $this->actor();
        $project = $this->readyProject();
        $data = CreateStorageLockData::new($actor->name());

        $this->workInRun($actor, 'x');
        $this->dispatch(
            new CreateStorageLockCommand($project->id, $project->getFolderStorage()->id, $actor->actorId(), $data),
        );

        $this->assertSame([], $this->dispatch(new DeleteStorageLocksCommand($actor->actorId())));
        $this->assertDatabaseHas('storage_locks', ['actor_id' => $actor->actorId()]);
    }
}
