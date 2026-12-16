<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\CommandTest;
use Tests\Drivers\AgentContainerTestCase;

#[CommandTest(FinishProcessCommand::class)]
final class FinishProcessTest extends AgentContainerTestCase
{
    private const string OUTPUT = 'all passed';

    public function test_the_process_keeps_what_it_printed_and_its_exit_code(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->recordEvents();

        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::from([
            'output' => self::OUTPUT,
            'exitCode' => 0,
        ])));

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(self::OUTPUT, $process->output->get());
        $this->assertSame(0, $process->exit_code->get());
        $this->assertRaised(ProcessFinished::class);
    }

    public function test_a_process_that_finished_cannot_finish_again(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::from(['output' => 'done'])));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::from(['output' => 'again'])));
    }
}
