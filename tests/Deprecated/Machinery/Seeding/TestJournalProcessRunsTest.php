<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * The test journal lets an agent's run go on past a quick command's wait, as a heartbeat after that wait records it.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalProcessRunsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_outlasted_run_spawned_and_issued_a_heartbeat(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->actAs('Runner')->processRun('Watch', 'sleep 60')->outlastedRun('Watch');

        $run = $journal->processRunCalled('Watch');
        $this->assertNotNull($run->started_at);
        $this->assertNotNull($run->heartbeat_at);
    }

    public function test_a_heartbeat_of_a_run_keeps_it_alive(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->actAs('Runner')->processRun('Watch', 'sleep 60')->heartbeatOfRun('Watch');

        $this->assertNotNull($journal->processRunCalled('Watch')->heartbeat_at);
    }

    public function test_a_segment_records_its_output_and_its_capture_is_marked(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->actAs('Runner')->processRun('Watch', 'sleep 60');
        $segment = $journal->processRunCalled('Watch')->createSegmentRun(new SegmentKey(1, 1, 'sleep'));
        $segment->start('host', 1);

        $journal->segmentOutput($segment, OutputStream::Stdout, "done\n")->segmentCaptureMarked($segment);

        $this->assertSame(1, $segment->chunks()->count());
        $this->assertNotNull($segment->refresh()->capture_state);
    }
}
