<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\RelayDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteAgentCommand::class)]
final class DeleteAgentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_the_agent_goes_and_its_actor_stays(): void
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));

        $this->recordEvents();

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

        $this->assertFalse($this->app->make(PresenceReader::class)->isOnline($agent->actorId()));
        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
        $this->assertTrue($this->app->make(ActorResolver::class)->findActor($agent->actorId())->isDefined());

        $this->assertRaised(
            AgentDeleted::class,
            fn (AgentDeleted $event) => $event->actorId === $agent->actorId(),
        );

        $this->assertDatabaseHas('actor_frames', ['actor_id' => $agent->actorId()]);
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

    public function test_a_subagent_deleted_between_two_turns_leaves_no_process(): void
    {
        $agent = $this->agentInOpenTerminal();
        $token = DriverRun::hashOf('turn-token');

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            'chat',
            $token,
            RelayDriver::class,
            DriverRunType::Terminal,
        ));

        $this->domain(CurrentRun::class)->enter($run);

        $create = new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('tests', 'npm test'));
        $process = $this->asActor($agent, fn (): ProcessResource => $this->dispatch($create));

        $ended = HookCall::ofHookType(HookType::SessionEnded);
        $this->dispatch(new RecordHookCallCommand($run->id, $ended, HookResponse::neutral()));

        $this->assertDatabaseMissing('processes', ['id' => $process->id, 'status' => ProcessStatus::Stopped]);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new(true)));

        $this->assertDatabaseHas('processes', ['id' => $process->id, 'status' => ProcessStatus::Stopped]);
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
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $run = new CreateDriverRunCommand(
            $agent->actorId(),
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
