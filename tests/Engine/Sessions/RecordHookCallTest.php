<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Events\HookCalled;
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

    /**
     * The id of a run of the test actor's program.
     */
    private function startRun(): string
    {
        $actorId = $this->actor()->getKey();

        return $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf('token'), StreamJsonDriver::class, None::create()))->id;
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
