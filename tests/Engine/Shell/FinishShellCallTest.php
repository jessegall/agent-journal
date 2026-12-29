<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Reflection\Reflector;
use App\Engine\Shell\Commands\FinishShellCall\FinishShellCallCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(FinishShellCallCommand::class)]
final class FinishShellCallTest extends EngineTestCase
{
    use MovesCommandsToBackground;

    private const string OUTPUT = 'all passed';

    public function test_the_command_of_an_agent_keeps_what_it_printed_and_its_exit_code(): void
    {
        $call = $this->startCall();

        $this->recordEvents();

        $this->dispatch(new FinishShellCallCommand($call->id, FinishProcessData::new(0, self::OUTPUT)));

        $finished = $call->refresh();

        $this->assertSame(ProcessStatus::Finished, $finished->status);
        $this->assertSame(self::OUTPUT, $finished->output->get());
        $this->assertSame(0, $finished->exit_code->get());
        $this->assertRaised(ProcessFinished::class);
    }

    public function test_a_command_that_finished_cannot_finish_again(): void
    {
        $call = $this->startCall();

        $this->dispatch(new FinishShellCallCommand($call->id, FinishProcessData::new(output: self::OUTPUT)));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new FinishShellCallCommand($call->id, FinishProcessData::new(output: 'again')));
    }

    public function test_the_commands_of_two_agents_that_finish_at_once_leave_each_other_alone(): void
    {
        $this->assertTrue(Reflector::of(FinishShellCallCommand::class)->hasAttribute(ChangesOwnRows::class));
    }

    /**
     * A shell command of an agent that still runs.
     */
    private function startCall(): Process
    {
        $runId = $this->workInRun($this->actor(), 'work')->id;

        return $this->moveCommandToBackground($runId, 'make test', 'call-1');
    }
}
