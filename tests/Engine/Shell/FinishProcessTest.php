<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(FinishProcessCommand::class)]
final class FinishProcessTest extends AgentContainerTestCase
{
    private const string OUTPUT = 'all passed';

    public function test_the_process_keeps_what_it_printed_and_its_exit_code(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->recordEvents();

        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::new(0, self::OUTPUT)));

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(self::OUTPUT, $process->output->get());
        $this->assertSame(0, $process->exit_code->get());
        $this->assertRaised(ProcessFinished::class);
    }

    public function test_the_end_of_a_quoted_process_carries_its_last_lines(): void
    {
        $actorId = $this->workingAgent();

        $data = CreateBackgroundProcessData::ofUser('setup', 'make setup | tee setup.log');

        $started = $this->dispatch(new CreateBackgroundProcessCommand($data));
        $output = implode("\n", array_map(static fn (int $line): string => "line {$line}", range(1, 40)))."\n";

        $this->recordEvents();

        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::new(1, $output)));

        $expected = implode("\n", array_map(static fn (int $line): string => "line {$line}", range(26, 40)));

        $this->assertRaised(
            BackgroundProcessEnded::class,
            static fn (BackgroundProcessEnded $ended): bool => $ended->lastLines->getOrElse('') === $expected,
        );
    }

    public function test_a_process_that_finished_cannot_finish_again(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::new(output: 'done')));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::new(output: 'again')));
    }
}
