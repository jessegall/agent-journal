<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\MoveProcessToBackground\MoveProcessToBackgroundCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessSource;
use App\Engine\Shell\Events\BackgroundProcessCreated;
use App\Engine\Shell\Models\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveProcessToBackgroundCommand::class)]
final class MoveProcessToBackgroundTest extends EngineTestCase
{
    public function test_a_running_command_of_the_shell_gets_a_number_and_moves_once(): void
    {
        $processId = $this->shellCommand();

        $this->recordEvents();

        foreach (range(1, 2) as $_) {
            $this->dispatch(new MoveProcessToBackgroundCommand($processId));
        }

        $process = Process::query()->findOrFail($processId);

        $this->assertSame(ProcessSource::Moved, $process->source);
        $this->assertTrue($process->number->isDefined());
        $this->assertRaisedTimes(BackgroundProcessCreated::class, 1);
    }

    public function test_a_command_that_ended_stays_where_it_is(): void
    {
        $processId = $this->shellCommand();

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(0, 'done')));
        $this->dispatch(new MoveProcessToBackgroundCommand($processId));

        $this->assertNotSame(ProcessSource::Moved, Process::query()->findOrFail($processId)->source);
    }

    /**
     * The id of a command an agent runs in its shell.
     */
    private function shellCommand(): string
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'a-chat',
            DriverRun::hashOf('a-token'),
            StreamJsonDriver::class,
        ));

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested('call-one', 'npm test')),
        );

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

        return Process::query()->sole()->id;
    }
}
