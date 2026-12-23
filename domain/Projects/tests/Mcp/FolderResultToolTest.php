<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Projects\Mcp\Tools\FolderResultTool;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(FolderResultTool::class)]
final class FolderResultToolTest extends EngineTestCase
{
    use PlaysFolderMachine;

    public function test_a_command_that_still_runs_is_followed(): void
    {
        [$project, $agent] = $this->agentOnMachine();

        $this->isMachineBusy = true;

        $queue = $this->app->make(FolderWorkQueue::class);
        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $work = $queue->add($digest, $agent->actorId(), 'sleep 60');

        $queue->take($digest);
        $queue->keepOutput($digest, $work, 'so far');

        $this->follow($agent, ['id' => $work])->assertOk()->assertSee('running')->assertSee('so far');
    }

    public function test_a_command_of_another_agent_is_refused(): void
    {
        [$project, $agent] = $this->agentOnMachine();

        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $work = $this->app->make(FolderWorkQueue::class)->add($digest, $this->newActor()->actorId(), 'ls');

        $this->follow($agent, ['id' => $work])->assertHasErrors([__('projects.refused.unknown_folder_work')]);
    }

    public function test_an_agent_that_knows_no_stop_tool_yet_stops_only_its_own_command(): void
    {
        [$project, $agent] = $this->agentOnMachine();

        $this->isMachineBusy = true;

        $queue = $this->app->make(FolderWorkQueue::class);
        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $workId = $queue->add($digest, $agent->actorId(), 'sleep 60');
        $foreignId = $queue->add($digest, $this->newActor()->actorId(), 'sleep 60');

        $queue->take($digest);
        $queue->take($digest);

        $this->follow($agent, ['id' => $workId, 'stop' => true])->assertOk();
        $this->follow($agent, ['id' => $foreignId, 'stop' => true])
            ->assertHasErrors([__('projects.refused.unknown_folder_work')]);

        $this->assertFalse($queue->keepOutput($digest, $workId, 'so far'));
        $this->assertTrue($queue->keepOutput($digest, $foreignId, 'so far'));
    }

    /**
     * Follows a command with the tool as the agent.
     *
     * @param  Actor  $agent
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    private function follow(Actor $agent, array $arguments): TestResponse
    {
        return $this->asActor($agent, fn () => JournalServer::tool(FolderResultTool::class, $arguments));
    }
}
