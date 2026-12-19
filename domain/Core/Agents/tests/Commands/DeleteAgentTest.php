<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[CommandTest(DeleteAgentCommand::class)]
final class DeleteAgentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_the_agent_goes_and_its_actor_stays(): void
    {
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $participant->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $this->recordEvents();

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
        $this->assertTrue($this->domain(ActorsApi::class)->find($participant->actorId())->isDefined());

        $this->assertRaised(
            AgentDeleted::class,
            fn (AgentDeleted $event) => $event->actorId === $participant->actorId(),
        );

        $this->assertDatabaseHas('actor_frames', ['actor_id' => $participant->actorId()]);
    }

    public function test_an_unknown_agent_is_not_found(): void
    {
        $this->assertThrows(
            fn () => $this->dispatch(new DeleteAgentCommand('01JABCDEFGHJKMNPQRSTVWXYZ0', DeleteAgentData::new())),
            ModelNotFoundException::class,
        );
    }

    public function test_an_agent_with_an_open_terminal_is_refused_without_force(): void
    {
        $agent = $this->agentInOpenTerminal();

        $this->assertThrows(
            fn () => $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new())),
            AgentRefused::class,
        );

        $this->assertDatabaseHas('agents', ['id' => $agent->id]);
    }

    public function test_a_forced_delete_ends_the_runs_the_agent_had_open(): void
    {
        $agent = $this->agentInOpenTerminal();

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new(true)));

        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);

        $this->assertDatabaseMissing('driver_runs', [
            'actor_id' => $agent->actorId,
            'is_ended' => false,
        ]);
    }

    public function test_a_native_child_that_still_runs_is_refused_also_with_force(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude');
        $child = $this->startedChildOf($host, $runId);
        $delete = new DeleteAgentCommand($child->id, DeleteAgentData::new(true));

        $this->assertThrows(fn () => $this->dispatch($delete), AgentRefused::class);

        $this->play($runId, 'claude', 'subagent stop');
        $this->dispatch($delete);

        $this->assertDatabaseMissing('agents', ['id' => $child->id]);
    }

    /**
     * An agent on a terminal driver whose terminal run has not ended.
     */
    private function agentInOpenTerminal(): AgentResource
    {
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $participant->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $run = new CreateDriverRunCommand(
            $participant->actorId(),
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        );

        $this->dispatch($run);

        return $agent;
    }
}
