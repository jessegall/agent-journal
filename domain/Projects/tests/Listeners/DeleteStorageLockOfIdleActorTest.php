<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Listeners\DeleteStorageLockOfIdleActor;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(DeleteStorageLockOfIdleActor::class)]
final class DeleteStorageLockOfIdleActorTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_folder_is_given_back_once_the_turn_ended(): void
    {
        $actor = $this->actor();
        $run = $this->workInRun($actor, 'x');

        $this->lockFolderOf($actor);
        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertDatabaseMissing('storage_locks', ['actor_id' => $actor->actorId()]);
    }

    public function test_a_command_that_goes_on_after_the_turn_keeps_the_folder_until_it_finished(): void
    {
        $actor = $this->actor();
        $run = $this->workInRun($actor, 'x');

        $this->lockFolderOf($actor);

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('usedSecondsOf')->andReturn(None::create());

        $launcher->shouldReceive('start')->andReturnTrue();

        $data = CreateBackgroundProcessData::new('server', 'npm start');

        $process = $this->dispatch(new CreateBackgroundProcessCommand($data));

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertDatabaseHas('storage_locks', ['actor_id' => $actor->actorId()]);

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new()));

        $this->assertDatabaseMissing('storage_locks', ['actor_id' => $actor->actorId()]);
    }

    /**
     * The actor's lock on the folder of a ready project.
     */
    private function lockFolderOf(Actor $actor): void
    {
        $project = $this->readyProject();
        $data = CreateStorageLockData::new($actor->name());

        $this->dispatch(
            new CreateStorageLockCommand($project->id, $project->getFolderStorage()->id, $actor->actorId(), $data),
        );
    }
}
