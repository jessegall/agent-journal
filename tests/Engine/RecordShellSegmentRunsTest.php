<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\RecordShellSegmentRuns\RecordShellSegmentRunsCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Data\ShellSegmentRunData;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\FindsShellSegments;

#[CommandTest(RecordShellSegmentRunsCommand::class)]
final class RecordShellSegmentRunsTest extends EngineTestCase
{
    use FindsShellSegments;

    private const string FIRST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC1';

    private const string SECOND_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC2';

    private string $actorId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actorId = $this->actor()->actorId();

        $this->dispatch(new RecordShellSegmentsCommand($this->actorId, 'toolu_1', 'make && ls', 'make && ls', [
            WrappedSegmentData::from(['id' => self::FIRST_ID, 'text' => 'make']),
            WrappedSegmentData::from(['id' => self::SECOND_ID, 'text' => 'ls']),
        ]));

        $this->recordEvents();
    }

    public function test_a_line_that_ended_gives_each_stop_to_its_agent_and_no_start(): void
    {
        $this->record(
            new ShellSegmentRunData(self::FIRST_ID, 100.001, new Some(100.002), 0),
            new ShellSegmentRunData(self::SECOND_ID, 100.003, new Some(100.004), 3),
        );

        $this->assertTrue($this->runningSegmentOf($this->actorId, 'make')->isEmpty());
        $this->assertNotRaised(ShellSegmentStarted::class);
        $this->assertRaised(
            ShellSegmentStopped::class,
            fn (ShellSegmentStopped $event): bool => $event->segmentId === self::SECOND_ID
                && $event->exitCode === 3
                && $event->actorId->get() === $this->actorId,
        );
    }

    public function test_a_segment_that_still_runs_starts_and_the_last_report_stops_it(): void
    {
        $this->record(new ShellSegmentRunData(self::FIRST_ID, 100.001, new None()));

        $running = $this->runningSegmentOf($this->actorId, 'make')->get();

        $this->assertSame([self::FIRST_ID, 100.001], [$running->id, $running->startedAt->get()]);
        $this->assertRaised(ShellSegmentStarted::class);
        $this->assertNotRaised(ShellSegmentStopped::class);

        $this->record(new ShellSegmentRunData(self::FIRST_ID, 100.001, new Some(104.5), 143));

        $this->assertTrue($this->runningSegmentOf($this->actorId, 'make')->isEmpty());
        $this->assertRaised(ShellSegmentStopped::class, static fn (ShellSegmentStopped $event): bool => $event->exitCode === 143);
    }

    public function test_a_report_that_comes_again_changes_nothing(): void
    {
        $run = new ShellSegmentRunData(self::FIRST_ID, 100.001, new Some(100.002), 0);

        $this->record($run);
        $this->recordEvents();
        $this->record($run);
        $this->record(new ShellSegmentRunData(self::FIRST_ID, 100.001, new None()));

        $this->assertNotRaised(ShellSegmentStarted::class);
        $this->assertNotRaised(ShellSegmentStopped::class);
        $this->assertTrue($this->runningSegmentOf($this->actorId, 'make')->isEmpty());
    }

    private function record(ShellSegmentRunData ...$runs): void
    {
        $this->dispatch(new RecordShellSegmentRunsCommand(RecordShellSegmentRunsData::new(array_values($runs))));
    }
}
