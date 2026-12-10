<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\AdvanceLiveReader\AdvanceLiveReaderCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A segment's live reader reads on from its position; a segment with no approved reader reads nothing.
 */
#[TestsCommand(AdvanceLiveReaderCommand::class)]
final class AdvanceLiveReaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_segment_with_no_reader_reads_nothing(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, 'cat'));

        $reading = $this->journal->asSystem(new AdvanceLiveReaderCommand($run->id, $segment->id))->get();

        $this->assertSame('', $reading->text);
    }
}
