<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordShellSegmentRuns\RecordShellSegmentRunsCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Data\ShellSegmentRunData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Listeners\EndStoppedLine;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Str;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(EndStoppedLine::class)]
final class EndStoppedLineTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_the_last_report_of_a_line_that_was_asked_to_end_ends_its_process_and_no_other(): void
    {
        $runId = $this->terminalRun();
        $stopped = $this->moveCommandToBackground($runId);
        $other = $this->moveCommandToBackground($runId, 'time make', 'other-call');
        $lines = [$this->recordSegmentOf($stopped), $this->recordSegmentOf($other)];

        $this->dispatch(new StopProcessCommand($stopped->id));

        $this->assertSame(ProcessStatus::Running, $stopped->refresh()->status);

        array_walk($lines, $this->reportEnd(...));

        $this->assertSame(ProcessStatus::Stopped, $stopped->refresh()->status);
        $this->assertSame(ProcessStatus::Running, $other->refresh()->status);
    }

    /**
     * Starts the run of a terminal chat, and gives its id.
     */
    private function terminalRun(): string
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        ))->id;
    }

    /**
     * Records one segment for the line of the process, and gives its id.
     */
    private function recordSegmentOf(Process $process): string
    {
        $id = (string) Str::ulid();
        $segment = WrappedSegmentData::from(['id' => $id, 'text' => 'npm test']);

        $this->dispatch(new RecordShellSegmentsCommand($process->actor_id, $process->tool_call_id, [$segment]));

        return $id;
    }

    /**
     * Records the report of a segment that started and ended.
     */
    private function reportEnd(string $segmentId): void
    {
        $at = (float) now()->getTimestamp();
        $run = new ShellSegmentRunData($segmentId, $at, new Some($at + 1), 143);

        $this->dispatch(new RecordShellSegmentRunsCommand(RecordShellSegmentRunsData::new([$run])));
    }
}
