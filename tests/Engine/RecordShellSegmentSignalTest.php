<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(RecordShellSegmentSignalCommand::class)]
final class RecordShellSegmentSignalTest extends EngineTestCase
{
    private const string FIRST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC1';

    public function test_a_segment_records_its_start_then_its_stop_and_exit_code(): void
    {
        $actorId = $this->actor()->actorId();
        $cache = $this->app->make(ShellSegmentCache::class);

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', 'npm test', 'npm test', [WrappedSegmentData::from([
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

        $started = $cache->awaitableSegmentOf($actorId, 'make')->get();

        $this->assertSame([self::FIRST_ID, 100.25], [$started->id, $started->startedAt->get()]);

        $this->dispatch(
            new RecordShellSegmentSignalCommand(
                self::FIRST_ID,
                RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, 102.5, 1),
            ),
        );

        $this->assertTrue($cache->awaitableSegmentOf($actorId, 'make')->isEmpty());
        $this->assertRaised(ShellSegmentStarted::class);

        $this->assertRaised(
            ShellSegmentStopped::class,
            static fn (ShellSegmentStopped $event): bool => $event->exitCode === 1,
        );
    }
}
