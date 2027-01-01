<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\EndStorageLockTurns\EndStorageLockTurnsCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Events\ProjectFolderReleased;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(EndStorageLockTurnsCommand::class)]
final class EndStorageLockTurnsTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_folder_is_free_for_a_turn_of_another_and_its_files_still_count_as_written_in(): void
    {
        $actor = $this->actor();
        $project = $this->readyProject();

        $this->lockFolderFor($actor, $project);

        $this->journal->dispatched([
            new EndStorageLockTurnsCommand($actor->actorId()),
        ], function (AssertableJournal $journal): void {
            $journal->assertRaised(ProjectFolderReleased::class, times: 1);
        });

        $storage = $project->getFolderStorage();

        $storage->assertNotHeldByOthers($this->newActor()->actorId());

        $this->expectExceptionObject(ProjectRefused::folderLockedBy($actor->name()));

        $storage->assertNotHeld();
    }

    public function test_an_actor_that_has_a_turn_again_keeps_its_folder(): void
    {
        $actor = $this->actor();
        $project = $this->readyProject();

        $this->workInRun($actor, 'x');
        $this->lockFolderFor($actor, $project);

        $this->assertSame([], $this->dispatch(new EndStorageLockTurnsCommand($actor->actorId())));
        $this->assertDatabaseHas('storage_locks', [
            'actor_id' => $actor->actorId(),
            'is_turn_over' => false,
        ]);
    }

    /**
     * Has the actor write in the folder of the project.
     */
    private function lockFolderFor(Actor $actor, Project $project): void
    {
        $data = CreateStorageLockData::new($actor->name());
        $storageId = $project->getFolderStorage()->id;

        $this->dispatch(new CreateStorageLockCommand($project->id, $storageId, $actor->actorId(), $data));
    }
}
