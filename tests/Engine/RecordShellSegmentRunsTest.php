<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CommandStartCount;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\RecordShellSegmentRuns\RecordShellSegmentRunsCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Data\ShellSegmentRunData;
use App\Engine\Shell\Events\LineSegmentsStopped;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\FindsShellSegments;

#[TestSubject(RecordShellSegmentRunsCommand::class)]
final class RecordShellSegmentRunsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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

        $this->dispatch(new RecordShellSegmentsCommand($this->actorId, 'toolu_1', [
            WrappedSegmentData::from([
                'id' => self::FIRST_ID,
                'text' => 'make',
            ]),
            WrappedSegmentData::from([
                'id' => self::SECOND_ID,
                'text' => 'ls',
            ]),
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
            LineSegmentsStopped::class,
            fn (LineSegmentsStopped $event): bool => $event->actorId === $this->actorId
                && $event->exitCodes === [
                    self::FIRST_ID => 0,
                    self::SECOND_ID => 3,
                ]
                && $event->endingCallIds === [],
        );
    }

    public function test_a_report_asks_once_whether_its_line_was_asked_to_end_however_many_segments_it_has(): void
    {
        $runs = [
            new ShellSegmentRunData(self::FIRST_ID, 100.001, new Some(100.002), 0),
            new ShellSegmentRunData(self::SECOND_ID, 100.003, new Some(100.004), 0),
            new ShellSegmentRunData(self::FIRST_ID, 100.005, new Some(100.006), 0),
        ];

        $this->assertCount(1, $this->queriesOn('processes', fn () => $this->record(...$runs)));
        $this->assertRaisedTimes(LineSegmentsStopped::class, 1);
    }

    public function test_a_segment_that_still_runs_starts_and_the_last_report_stops_it(): void
    {
        $this->record(new ShellSegmentRunData(self::FIRST_ID, 100.001, new None()));

        $running = $this->runningSegmentOf($this->actorId, 'make')->get();

        $this->assertSame([self::FIRST_ID, 100.001], [$running->id, $running->startedAt->get()]);
        $this->assertRaised(ShellSegmentStarted::class);
        $this->assertNotRaised(LineSegmentsStopped::class);

        $this->record(new ShellSegmentRunData(self::FIRST_ID, 100.001, new Some(104.5), 143));

        $this->assertTrue($this->runningSegmentOf($this->actorId, 'make')->isEmpty());

        $this->assertRaised(
            LineSegmentsStopped::class,
            static fn (LineSegmentsStopped $event): bool => $event->exitCodes === [self::FIRST_ID => 143],
        );
    }

    public function test_a_report_that_comes_again_changes_nothing(): void
    {
        $run = new ShellSegmentRunData(self::FIRST_ID, 100.001, new Some(100.002), 0);

        $this->record($run);
        $this->recordEvents();

        $this->record($run, new ShellSegmentRunData(self::FIRST_ID, 100.001, new None()));

        $reads = Event::dispatched(
            CacheHit::class,
            static fn (CacheHit $event): bool => $event->key === 'shell-call-segment:'.self::FIRST_ID,
        );

        $this->assertCount(2, $reads);
        $this->assertNotRaised(ShellSegmentStarted::class);
        $this->assertNotRaised(LineSegmentsStopped::class);
        $this->assertTrue($this->runningSegmentOf($this->actorId, 'make')->isEmpty());
    }

    public function test_a_loop_counts_each_start_and_a_long_command_one_also_when_reported_again(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $at = now()->getTimestamp();

        $loop = array_map(
            static fn (int $round): ShellSegmentRunData => new ShellSegmentRunData(
                self::FIRST_ID,
                $at + $round / 100,
                new Some($at + $round / 100 + 0.001),
                0,
            ),
            range(1, 60),
        );

        $long = new ShellSegmentRunData(self::SECOND_ID, $at, new None());

        $this->record(...$loop);
        $this->record($long);
        $this->record(...$loop);
        $this->record($long);

        $this->travel(10)->seconds();

        $counts = $this->app->make(CommandStartCounter::class)->collect()->counts;

        $this->assertSame([61], array_map(static fn (CommandStartCount $count): int => $count->starts, $counts));
    }

    /**
     * @return void
     */
    private function record(ShellSegmentRunData ...$runs): void
    {
        $this->dispatch(new RecordShellSegmentRunsCommand(RecordShellSegmentRunsData::new(array_values($runs))));
    }
}
