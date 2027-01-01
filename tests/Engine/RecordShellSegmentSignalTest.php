<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CommandStartCount;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\FindsShellSegments;

#[TestSubject(RecordShellSegmentSignalCommand::class)]
final class RecordShellSegmentSignalTest extends EngineTestCase
{
    use FindsShellSegments;

    private const string FIRST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC1';

    public function test_a_segment_records_its_start_then_its_stop_and_exit_code(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', [WrappedSegmentData::from([
            'id' => self::FIRST_ID,
            'text' => 'make',
        ])]));

        $this->recordEvents();

        $this->dispatch(
            new RecordShellSegmentSignalCommand(
                self::FIRST_ID,
                RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, 100.25),
            ),
        );

        $started = $this->runningSegmentOf($actorId, 'make')->get();

        $this->assertSame([self::FIRST_ID, 100.25], [$started->id, $started->startedAt->get()]);

        $this->dispatch(
            new RecordShellSegmentSignalCommand(
                self::FIRST_ID,
                RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, 102.5, 1),
            ),
        );

        $this->assertTrue($this->runningSegmentOf($actorId, 'make')->isEmpty());
        $this->assertRaised(ShellSegmentStarted::class);

        $this->assertRaised(
            ShellSegmentStopped::class,
            static fn (ShellSegmentStopped $event): bool => $event->exitCode === 1
                && $event->actorId->get() === $actorId,
        );
    }

    public function test_a_start_reported_again_counts_once_and_the_next_round_of_a_loop_again(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $actorId = $this->actor()->actorId();
        $segment = WrappedSegmentData::from([
            'id' => self::FIRST_ID,
            'text' => 'make',
        ]);

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', [$segment]));

        $at = (float) now()->getTimestamp();

        $this->signal(ShellSegmentSignal::Started, $at);
        $this->signal(ShellSegmentSignal::Started, $at + 0.5);
        $this->signal(ShellSegmentSignal::Stopped, $at + 1);
        $this->signal(ShellSegmentSignal::Started, $at + 2);

        $this->travel(10)->seconds();

        $this->assertSame([2], $this->counted());
    }

    public function test_a_command_the_journal_runs_for_itself_counts_for_nobody(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $this->app->make(ShellSegmentCache::class)
            ->registerProcess($this->actor()->actorId(), self::FIRST_ID, 'read', 'token');

        $this->signal(ShellSegmentSignal::Started, (float) now()->getTimestamp());
        $this->travel(10)->seconds();

        $this->assertSame([], $this->counted());
    }

    /**
     * @return void
     */
    private function signal(ShellSegmentSignal $signal, float $at): void
    {
        $data = RecordShellSegmentSignalData::new($signal, $at);

        $this->dispatch(new RecordShellSegmentSignalCommand(self::FIRST_ID, $data));
    }

    /**
     * @return list<int>
     */
    private function counted(): array
    {
        $counts = $this->app->make(CommandStartCounter::class)->collect()->counts;

        return array_map(static fn (CommandStartCount $count): int => $count->starts, $counts);
    }
}
