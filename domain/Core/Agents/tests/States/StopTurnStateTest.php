<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\States\StopTurnState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use PhpOption\None;

#[StateTest(StopTurnState::class)]
final class StopTurnStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_stopped_turn_ends_at_its_next_tool_call_once(): void
    {
        $actorId = $this->agentActor()->getKey();
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->dispatch(new StopDriverRunCommand($run->id));

        $stopped = $this->toolRequestOf($actorId);
        $next = $this->toolRequestOf($actorId);

        $this->assertSame([HookDecision::Stop, HookDecision::Neutral], [$stopped->decision, $next->decision]);
    }

    public function test_a_new_turn_forgets_a_stop_requested_for_before_it(): void
    {
        $actorId = $this->agentActor()->getKey();
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->dispatch(new StopDriverRunCommand($run->id));

        $call = new HookCall('SessionStart', '', None::create(), [], ToolType::Other, None::create());

        $this->dispatch(new ListenHookCommand($actorId, $call));

        $reply = $this->toolRequestOf($actorId);

        $this->assertSame(HookDecision::Neutral, $reply->decision);
    }

    /**
     * The answer to the waiter beside the actor's program asking whether work waits.
     */
    private function wakeOf(string $actorId): HookResponse
    {
        return $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType(HookType::WakeRequested)));
    }

    /**
     * The answer to the actor's program asking to use the shell.
     */
    private function toolRequestOf(string $actorId): HookResponse
    {
        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
