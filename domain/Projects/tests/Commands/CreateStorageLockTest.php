<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\StorageLockResource;
use Domain\Projects\Tests\Support\SeedsStorage;

#[CommandTest(CreateStorageLockCommand::class)]
final class CreateStorageLockTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_an_actor_locks_the_folder_once_however_often_it_starts(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $writerId = $this->newActor()->actorId();

        $first = $this->lock($project, $writerId, 'Ada');
        $again = $this->lock($project, $writerId, 'Ada');

        $this->assertSame($first->id, $again->id);
        $this->assertSame('/projects/atlas', $first->location);
    }

    public function test_a_second_actor_is_refused_the_folder_with_the_name_of_who_writes_there(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->lock($project, $this->newActor()->actorId(), 'Ada');

        $this->expectExceptionObject(ProjectRefused::folderLockedBy('Ada'));

        $this->lock($project, $this->newActor()->actorId(), 'Grace');
    }

    public function test_a_folder_inside_a_locked_folder_is_refused_and_a_folder_beside_it_is_not(): void
    {
        $this->actor();

        $outer = $this->readyProject();
        $beside = $this->readyProject('/projects/beacon');
        $inner = $this->readyProject('/projects/atlas/web');

        $this->lock($outer, $this->newActor()->actorId(), 'Ada');

        $besideLock = $this->lock($beside, $this->newActor()->actorId(), 'Grace');

        $this->assertSame('/projects/beacon', $besideLock->location);

        $this->expectExceptionObject(ProjectRefused::folderLockedBy('Ada'));

        $this->lock($inner, $this->newActor()->actorId(), 'Linus');
    }

    /**
     * The actor's lock on the project's folder.
     */
    private function lock(Project $project, string $actorId, string $holderName): StorageLockResource
    {
        $data = CreateStorageLockData::new($holderName);
        $storageId = $project->getFolderStorage()->id;

        return $this->dispatch(new CreateStorageLockCommand($project->id, $storageId, $actorId, $data));
    }
}
