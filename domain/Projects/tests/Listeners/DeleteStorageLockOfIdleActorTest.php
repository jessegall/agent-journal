<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Listeners\DeleteStorageLockOfIdleActor;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Projects\Tests\Support\StartsProcesses;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteStorageLockOfIdleActor::class)]
final class DeleteStorageLockOfIdleActorTest extends EngineTestCase
{
    use SeedsStorage;
    use StartsProcesses;

    public function test_the_folder_is_given_back_once_the_turn_ended(): void
    {
        $actor = $this->actor();
        $run = $this->workInRun($actor, 'x');

        $this->lockFolderFor($actor);
        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertDatabaseMissing('storage_locks', ['actor_id' => $actor->actorId()]);
    }

    #[TestWith([ProcessType::Command])]
    #[TestWith([ProcessType::Test])]
    #[TestWith([ProcessType::Build])]
    public function test_a_command_that_goes_on_after_the_turn_keeps_the_lock_and_lets_another_agent_have_a_turn(
        ProcessType $type,
    ): void {
        $agent = $this->actor();
        $process = $this->idleBesideProcess($agent, $type);

        $this->assertDatabaseHas('storage_locks', ['actor_id' => $agent->actorId()]);

        $second = $this->newActor();

        $this->lockFolderFor($second);

        $this->assertFolderRefused($agent);
        $this->assertDatabaseHas('storage_locks', [
            'actor_id' => $second->actorId(),
            'is_turn_over' => false,
        ]);

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new()));

        $this->assertDatabaseMissing('storage_locks', ['actor_id' => $agent->actorId()]);
    }

    #[TestWith([ProcessType::Server])]
    #[TestWith([ProcessType::Monitor])]
    public function test_another_writer_starts_beside_an_idle_agent_whose_server_or_monitor_stays_on(
        ProcessType $type,
    ): void {
        $process = $this->idleBesideProcess($this->actor(), $type);
        $second = $this->newActor();

        $this->lockFolderFor($second);

        $this->assertDatabaseCount('storage_locks', 1);
        $this->assertDatabaseHas('storage_locks', ['actor_id' => $second->actorId()]);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);
    }

    public function test_an_agent_at_work_keeps_the_folder_beside_its_server(): void
    {
        $agent = $this->actor();

        $this->workInRun($agent, 'x');
        $this->lockFolderFor($agent);
        $this->startProcess(ProcessType::Server);

        $this->assertFolderRefused($this->newActor());
    }

    public function test_a_command_that_becomes_a_server_gives_the_folder_back(): void
    {
        $agent = $this->actor();
        $process = $this->idleBesideProcess($agent, ProcessType::Command);

        $this->dispatch(new UpdateProcessCommand($process->id, UpdateProcessData::new(ProcessType::Server)));

        $this->assertDatabaseMissing('storage_locks', ['actor_id' => $agent->actorId()]);
    }

    /**
     * A process of the type that goes on after the turn of the agent, which held the folder of the project, ended.
     */
    private function idleBesideProcess(Actor $agent, ProcessType $type): ProcessResource
    {
        $run = $this->workInRun($agent, 'x');

        $this->lockFolderFor($agent);

        $process = $this->startProcess($type);

        $this->dispatch(new EndDriverRunCommand($run->id));

        return $process;
    }

    /**
     * Checks that the actor may not write in the folder now, as another one writes there.
     */
    private function assertFolderRefused(Actor $actor): void
    {
        try {
            $this->lockFolderFor($actor);
        } catch (ProjectRefused $refusal) {
            $this->assertTrue($refusal->isFolderLocked());

            return;
        }

        $this->fail('Two actors write in one folder.');
    }

    /**
     * The actor's lock on the folder of the one project, which is made when it is not there yet.
     */
    private function lockFolderFor(Actor $actor): void
    {
        $project = Project::query()->option()->getOrCall($this->readyProject(...));
        $data = CreateStorageLockData::new($actor->name());

        $this->dispatch(
            new CreateStorageLockCommand($project->id, $project->getFolderStorage()->id, $actor->actorId(), $data),
        );
    }
}
