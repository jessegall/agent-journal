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

    public function test_a_command_that_still_runs_is_followed_and_stopped(): void
    {
        [$project, $agent] = $this->agentOnMachine();

        $this->isMachineBusy = true;

        $queue = $this->app->make(FolderWorkQueue::class);
        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $work = $queue->add($digest, $agent->actorId(), 'sleep 60');

        $queue->take($digest);
        $queue->keepOutput($digest, $work, 'so far');

        $this->follow($agent, ['id' => $work])->assertOk()->assertSee('running')->assertSee('so far');
        $this->follow($agent, [
            'id' => $work,
            'stop' => true,
        ])->assertOk();

        $this->assertFalse($queue->keepOutput($digest, $work, 'so far'));
    }

    public function test_a_command_of_another_agent_is_refused(): void
    {
        [$project, $agent] = $this->agentOnMachine();

        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $work = $this->app->make(FolderWorkQueue::class)->add($digest, $this->newActor()->actorId(), 'ls');

        $this->follow($agent, ['id' => $work])->assertHasErrors([__('projects.refused.unknown_folder_work')]);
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
