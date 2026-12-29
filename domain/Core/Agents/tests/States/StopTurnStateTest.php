<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\States\StopTurnState;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopTurnState::class)]
final class StopTurnStateTest extends EngineTestCase
{
    use ReadsOverview;
    use SeedsAccounts;

    /**
     * Ends a stopped run's processes against the suite's Docker, as no Docker is at hand in a test.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(DockerService::class, new SeenDocker());
    }

    public function test_a_stopped_turn_ends_at_its_next_tool_call_and_again_when_it_goes_on(): void
    {
        $actorId = $this->agentActor()->actorId();

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf('token'),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->dispatch(new StopDriverRunCommand($run->id));

        $stopped = $this->toolRequestOf($actorId);
        $next = $this->toolRequestOf($actorId);

        $this->assertSame([HookDecision::Stop, HookDecision::Stop], [$stopped->decision, $next->decision]);
    }

    public function test_a_new_turn_forgets_a_stop_requested_for_before_it(): void
    {
        $agent = $this->agentActor();
        $actorId = $agent->actorId();

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf('token'),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->dispatch(new StopDriverRunCommand($run->id));

        $call = new HookCall(
            'SessionStart',
            [],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($actorId, $call));
        $this->readOverviewAs($agent);

        $reply = $this->toolRequestOf($actorId);

        $this->assertSame(HookDecision::Neutral, $reply->decision);
    }

    public function test_a_stopped_turn_of_a_terminal_is_interrupted_at_the_waiters_next_question_once(): void
    {
        $actorId = $this->agentActor()->actorId();

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf('token'),
                driver: TerminalDriver::class,
                workingFolder: None::create(),
                type: DriverRunType::Terminal,
            ),
        );

        $this->dispatch(new StopDriverRunCommand($run->id));

        $interrupt = $this->wakeOf($actorId);
        $next = $this->wakeOf($actorId);

        $this->assertSame([HookDecision::Stop, HookDecision::Neutral], [$interrupt->decision, $next->decision]);
    }

    public function test_a_terminal_that_goes_on_after_a_stop_at_a_tool_is_interrupted(): void
    {
        $actorId = $this->agentActor()->actorId();
        $token = DriverRun::hashOf('token');

        $run = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', $token, TerminalDriver::class, DriverRunType::Terminal),
        );

        $this->dispatch(new StopDriverRunCommand($run->id));
        $this->toolRequestOf($actorId);

        $this->assertSame(HookDecision::Neutral, $this->wakeOf($actorId)->decision);

        $this->toolRequestOf($actorId);

        $this->assertSame(HookDecision::Stop, $this->wakeOf($actorId)->decision);
        $this->assertSame(HookDecision::Neutral, $this->wakeOf($actorId)->decision);
    }

    public function test_a_stop_reaches_only_the_run_it_was_meant_for_and_goes_when_the_next_prompt_came_first(): void
    {
        $actorId = $this->agentActor()->actorId();

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf('token'),
                driver: TerminalDriver::class,
                workingFolder: None::create(),
                type: DriverRunType::Terminal,
            ),
        );

        $this->dispatch(new StopDriverRunCommand($run->id));

        $interrupt = HookCall::ofHookType(HookType::InterruptRequested);
        $ofOther = $this->dispatch(new ListenHookCommand($actorId, $interrupt->fromRun('another-run')));

        $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType(HookType::PromptSubmitted)));

        $late = $this->dispatch(new ListenHookCommand($actorId, $interrupt->fromRun($run->id)));

        $this->assertSame([HookDecision::Neutral, HookDecision::Neutral], [$ofOther->decision, $late->decision]);
    }

    /**
     * The answer to the waiter beside the actor's driver asking whether work waits.
     */
    private function wakeOf(string $actorId): HookResponse
    {
        return $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType(HookType::InterruptRequested)));
    }

    /**
     * The answer to the actor's driver asking to use the shell.
     */
    private function toolRequestOf(string $actorId): HookResponse
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
