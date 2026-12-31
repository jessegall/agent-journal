<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Exceptions\DriverRunRefused;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopDriverRunCommand::class)]
final class StopDriverRunTest extends EngineTestCase
{
    public function test_an_open_run_is_requested_to_stop(): void
    {
        $actorId = $this->actor()->actorId();
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->recordEvents();

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->assertRaised(DriverRunStopRequested::class);
        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_stop_requested);
    }

    public function test_a_run_that_ended_is_refused(): void
    {
        $actorId = $this->actor()->actorId();
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->expectExceptionObject(DriverRunRefused::ended());

        $this->dispatch(new StopDriverRunCommand($run->id));
    }

    public function test_a_stop_of_a_turn_that_is_over_is_refused_and_leaves_the_next_turn_alone(): void
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('token'),
            driver: TerminalDriver::class,
            workingFolder: None::create(),
            type: DriverRunType::Terminal,
        ));

        $first = $this->turnStartedBy($run->id, HookType::SessionStarted);
        $next = $this->turnStartedBy($run->id, HookType::SessionResumed);

        $this->assertThrows(
            fn () => $this->dispatch(new StopDriverRunCommand($run->id, turnId: new Some($first))),
            DriverRunRefused::class,
        );
        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_stop_requested);

        $this->dispatch(new StopDriverRunCommand($run->id, turnId: new Some($next)));
        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_stop_requested);
    }

    /**
     * The turn the run works on after the hook call.
     */
    private function turnStartedBy(string $runId, HookType $hookType): string
    {
        $call = HookCall::ofHookType($hookType);

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        return DriverRun::query()->findOrFail($runId)->current_turn_id->get();
    }
}
