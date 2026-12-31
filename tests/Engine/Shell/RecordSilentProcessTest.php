<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Drivers\AgentContainer;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\RecordSilentProcess\RecordSilentProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessRanSilently;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessorTimeCache;
use App\Engine\Shell\ProcessSupervisor;
use App\Engine\Shell\Resources\ProcessResource;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(RecordSilentProcessCommand::class)]
final class RecordSilentProcessTest extends AgentContainerTestCase
{
    private string $actorId;

    public function test_a_test_that_works_without_printing_is_noted_once(): void
    {
        $process = $this->startWorking('npm test');

        $this->recordEvents();

        $this->superviseAfterMinutes($process, 2);
        $this->superviseAfterMinutes($process, 1);

        $this->assertRaisedTimes(ProcessRanSilently::class, 1);
        $this->assertTrue(Process::query()->findOrFail($process->id)->wasSilent());
    }

    public function test_one_that_streams_is_left_alone(): void
    {
        $process = $this->startWorking('go test ./...');

        $this->recordEvents();

        $this->travel(2)->minutes();
        $this->printNow($process, 'ok');
        $this->workFor($process);
        $this->superviseAll();

        $this->assertNotRaised(ProcessRanSilently::class);
    }

    public function test_one_that_says_it_waits_is_left_alone(): void
    {
        $process = $this->startWorking('pytest');

        $this->writeOutput($process, "\033]9;4;4\007");
        $this->recordEvents();

        $this->superviseAfterMinutes($process, 3);
        $this->superviseAfterMinutes($process, 1);

        $this->assertNotRaised(ProcessRanSilently::class);
    }

    public function test_one_whose_work_runs_elsewhere_is_noted_after_two_minutes_without_output(): void
    {
        $process = $this->startWorking('dotnet test', isExternal: true);

        $this->recordEvents();

        $this->travel(90)->seconds();
        $this->superviseAll();
        $this->assertNotRaised(ProcessRanSilently::class);

        $this->travel(90)->seconds();
        $this->superviseAll();
        $this->assertRaisedTimes(ProcessRanSilently::class, 1);
    }

    public function test_the_next_start_of_the_same_command_is_noted_at_once(): void
    {
        $process = $this->startWorking('npm test');

        $this->superviseAfterMinutes($process, 2);
        $this->recordEvents();

        $this->start('npm test');
        $this->start('npm test -- --verbose');

        $this->assertRaisedTimes(ProcessRanSilently::class, 1);
    }

    /**
     * A test that runs and whose program began.
     */
    private function startWorking(string $command, bool $isExternal = false): ProcessResource
    {
        $process = $this->start($command, $isExternal);
        $signal = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $signal));

        return $process;
    }

    private function start(string $command, bool $isExternal = false): ProcessResource
    {
        $this->actorId ??= $this->workingAgent();

        $data = CreateBackgroundProcessData::new('tests', $command, ProcessType::Test, isExternal: $isExternal);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }

    /**
     * Lets the minutes pass while the process uses the processor, and has the supervisor look.
     */
    private function superviseAfterMinutes(ProcessResource $process, int $minutes): void
    {
        $this->travel($minutes)->minutes();
        $this->workFor($process);
        $this->superviseAll();
    }

    /**
     * Reports two readings of processor time, the second higher.
     */
    private function workFor(ProcessResource $process): void
    {
        $times = $this->app->make(ProcessorTimeCache::class);

        $times->record($this->actorId, [$process->id => 1.0]);

        $this->travel(1)->seconds();

        $times->record($this->actorId, [$process->id => 2.0]);
    }

    /**
     * Writes output whose file is as new as the time of the test.
     */
    private function printNow(ProcessResource $process, string $text): void
    {
        $this->writeOutput($process, $text);

        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($process->actorId)->processesFolderIn($root);

        touch("{$folder}/{$process->id}.log", now()->getTimestamp());
    }

    private function superviseAll(): void
    {
        $this->app->make(ProcessSupervisor::class)();
    }
}
