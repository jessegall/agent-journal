<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Projects\Mcp\Tools\FolderStopTool;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderStopTool::class)]
final class FolderStopToolTest extends EngineTestCase
{
    use PlaysFolderMachine;

    public function test_an_agent_stops_its_own_command_and_is_refused_that_of_another(): void
    {
        [$project, $agent] = $this->agentOnMachine();

        $this->isMachineBusy = true;

        $queue = $this->app->make(FolderWorkQueue::class);
        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $workId = $queue->add($digest, $agent->actorId(), 'sleep 60');
        $foreignId = $queue->add($digest, $this->newActor()->actorId(), 'sleep 60');

        $queue->take($digest);
        $queue->keepOutput($digest, $workId, 'so far');

        $this->asActor($agent, fn () => JournalServer::tool(FolderStopTool::class, ['id' => $workId]))
            ->assertOk()
            ->assertSee('so far');
        $this->asActor($agent, fn () => JournalServer::tool(FolderStopTool::class, ['id' => $foreignId]))
            ->assertHasErrors([__('projects.refused.unknown_folder_work')]);

        $this->assertFalse($queue->keepOutput($digest, $workId, 'so far'));
    }
}
