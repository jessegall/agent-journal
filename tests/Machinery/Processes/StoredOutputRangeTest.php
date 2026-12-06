<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Bus\Contracts\CommandBus;
use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\StoredOutput;
use App\Resolvers\Processes\SegmentRunResolver;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A range of a stored stream is read from the chunks that meet it, across chunk edges, at absolute offsets.
 */
#[TestsMachinery(StoredOutput::class)]
final class StoredOutputRangeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_range_reads_across_chunk_edges_at_its_offsets(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $bus = $this->app->make(CommandBus::class);

        $chunks = [0 => 'hello ', 6 => 'world', 11 => '!!'];
        $written = implode('', $chunks);

        foreach ($chunks as $from => $text) {
            $bus->run(
                new RecordRunChunkCommand($run->id, 1, 1, 'cat', OutputStream::Stdout, $from, base64_encode($text)),
            );
        }

        $segment = SegmentRunResolver::latestAttemptAt($run->id, 1)->one()->resolve();
        $output = $this->app->make(StoredOutput::class);

        $this->assertSame(
            [substr($written, 3, 5), substr($written, 10), ''],
            [
                $output->range($segment, OutputStream::Stdout, 3, 5),
                $output->range($segment, OutputStream::Stdout, 10, 100),
                $output->range($segment, OutputStream::Stdout, 13, 5),
            ],
        );
    }

    public function test_lines_read_back_leave_out_a_line_the_window_cuts_and_lines_read_on_stop_after_a_whole_line(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Print', 'yes')
            ->runningSegment('Print', new SegmentKey(1, 1, 'yes'))
            ->processRunCalled('Print');
        $line = str_repeat('y', 99)."\n";
        $text = str_repeat($line, 200).'open';
        $this->app->make(CommandBus::class)->run(
            new RecordRunChunkCommand($run->id, 1, 1, 'yes', OutputStream::Stdout, 0, base64_encode($text)),
        );
        $segment = SegmentRunResolver::latestAttemptAt($run->id, 1)->one()->resolve();
        $output = $this->app->make(StoredOutput::class);

        $back = $output->linesBefore($segment, OutputStream::Stdout, 200 * 100, 1_000);
        $on = $output->linesFrom($segment, OutputStream::Stdout, 0);
        $end = $output->linesFrom($segment, OutputStream::Stdout, 199 * 100);

        $this->assertSame(0, $back['before'] % 100);
        $this->assertSame(StoredOutput::TAIL_BYTE_LIMIT - StoredOutput::TAIL_BYTE_LIMIT % 100, 200 * 100 - $back['before']);
        $this->assertSame(0, $on['next'] % 100);
        $this->assertFalse($on['isLastLineOpen']);
        $this->assertTrue($end['isLastLineOpen']);
        $this->assertSame(200 * 100, $end['next']);
        $this->assertSame(200 * 100, $output->openLineStart($segment, OutputStream::Stdout));
    }
}
