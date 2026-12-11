<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\States;

use App\Engine\Actors\KeyedActor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsStore;
use Domain\Agents\States\AgentsRootState;
use PhpOption\None;

#[Tests(AgentsRootState::class)]
final class AgentsRootStateTest extends EngineTestCase
{
    public function test_a_stopped_turn_ends_at_its_next_tool_call_once(): void
    {
        $actorId = $this->domain(ActorsStore::class)->create(KeyedActor::fresh())->id;
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf('token'), driver: 'claude.stream-json'));
        $this->dispatch(new StopDriverRunCommand($actorId, $run->id));

        $stopped = $this->toolRequestOf($actorId);
        $next = $this->toolRequestOf($actorId);

        $this->assertSame([HookDecision::Stop, HookDecision::Neutral], [$stopped->decision, $next->decision]);
    }

    public function test_a_new_turn_forgets_a_stop_asked_for_before_it(): void
    {
        $actorId = $this->domain(ActorsStore::class)->create(KeyedActor::fresh())->id;
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf('token'), driver: 'claude.stream-json'));
        $this->dispatch(new StopDriverRunCommand($actorId, $run->id));
        $start = new HookCall('SessionStart', '', None::create(), [], ToolType::Other, None::create());
        $this->dispatch(new ListenHookCommand($actorId, $start));

        $answer = $this->toolRequestOf($actorId);

        $this->assertSame(HookDecision::Neutral, $answer->decision);
    }

    /**
     * The answer to the actor's program asking to use the shell.
     */
    private function toolRequestOf(string $actorId): HookAnswer
    {
        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
