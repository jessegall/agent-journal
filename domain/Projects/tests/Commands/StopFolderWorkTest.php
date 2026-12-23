<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\StopFolderWork\StopFolderWorkCommand;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StopFolderWorkCommand::class)]
final class StopFolderWorkTest extends EngineTestCase
{
    use PlaysFolderMachine;

    public function test_an_agent_stops_its_own_command_and_never_that_of_another(): void
    {
        [$project, $agent] = $this->agentOnMachine();

        $queue = $this->app->make(FolderWorkQueue::class);
        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $workId = $queue->add($digest, $agent->actorId(), 'sleep 60');
        $foreignId = $queue->add($digest, $this->newActor()->actorId(), 'sleep 60');

        $this->asActor($agent, fn () => $this->dispatch(new StopFolderWorkCommand($workId)));

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch(new StopFolderWorkCommand($foreignId))),
            ProjectRefused::class,
        );

        $this->assertTrue($queue->find($digest, $workId)->get()->isStopped);
        $this->assertFalse($queue->find($digest, $foreignId)->get()->isStopped);
    }
}
