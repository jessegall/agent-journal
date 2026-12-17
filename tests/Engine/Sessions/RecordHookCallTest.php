<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\TurnEnded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[CommandTest(RecordHookCallCommand::class)]
final class RecordHookCallTest extends EngineTestCase
{
    public function test_a_call_is_kept_on_its_run_and_numbered_in_order(): void
    {
        $runId = $this->startRun();

        $this->recordEvents();

        $first = $this->record($runId, 'UserPromptSubmit');
        $second = $this->record($runId, 'Stop');

        $this->assertSame([1, 2], [$first->number, $second->number]);
        $this->assertSame(['UserPromptSubmit', 'Stop'], [$first->event, $second->event]);
        $this->assertRaisedTimes(HookCalled::class, 2);
    }

    public function test_a_headless_run_is_one_turn(): void
    {
        $runId = $this->startRun();

        $first = $this->record($runId, 'UserPromptSubmit');
        $second = $this->record($runId, 'Stop');

        $this->assertSame([$runId, $runId], [$first->turnId->get(), $second->turnId->get()]);
    }

    public function test_a_terminal_turn_runs_from_a_prompt_until_a_stop_goes_through(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);

        $this->recordEvents();

        $start = $this->record($runId, 'SessionStart');
        $prompt = $this->record($runId, 'UserPromptSubmit');
        $stop = $this->record($runId, 'Stop');
        $next = $this->record($runId, 'UserPromptSubmit');

        $this->assertSame($start->turnId->get(), $prompt->turnId->get());
        $this->assertSame($prompt->turnId->get(), $stop->turnId->get());
        $this->assertNotSame($stop->turnId->get(), $next->turnId->get());
        $this->assertRaised(TurnEnded::class, static fn (TurnEnded $event): bool => $event->turnId === $stop->turnId->get());
    }

    /**
     * The id of a run of the test actor's program.
     */
    private function startRun(DriverRunType $type = DriverRunType::Turn): string
    {
        $actorId = $this->actor()->getKey();
        $command = new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf('token'), StreamJsonDriver::class, None::create(), $type);

        return $this->dispatch($command)->id;
    }

    /**
     * Records a hook call of the run and gives the kept call.
     */
    private function record(string $runId, string $event): DriverRunHookCallResource
    {
        $call = new HookCall($event, '', None::create(), [], ToolType::Other, None::create());

        return $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }
}
