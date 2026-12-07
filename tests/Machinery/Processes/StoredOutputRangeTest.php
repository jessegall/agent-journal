<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Bus\Contracts\CommandBus;
use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\StoredOutput;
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
                new RecordRunChunkCommand(
                    $run->id,
                    node: 1,
                    attempt: 1,
                    operation: 'cat',
                    stream: OutputStream::Stdout,
                    offset: $from,
                    bytes: base64_encode($text),
                ),
            );
        }

        $segment = $run->load('segments')->segments->where('syntax_node', 1)->sortByDesc('attempt')->firstOrFail();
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

    public function test_lines_read_back_leave_out_a_line_the_window_cuts(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Print', 'yes')
            ->runningSegment('Print', new SegmentKey(1, 1, 'yes'))
            ->processRunCalled('Print');
        $line = str_repeat('y', 99)."\n";
        $text = str_repeat($line, 200).'open';
        $this->app->make(CommandBus::class)->run(
            new RecordRunChunkCommand(
                $run->id,
                node: 1,
                attempt: 1,
                operation: 'yes',
                stream: OutputStream::Stdout,
                offset: 0,
                bytes: base64_encode($text),
            ),
        );
        $segment = $run->load('segments')->segments->where('syntax_node', 1)->sortByDesc('attempt')->firstOrFail();
        $output = $this->app->make(StoredOutput::class);

        $back = $output->linesBefore($segment, OutputStream::Stdout, 200 * 100, 1_000);

        $this->assertSame(0, $back['before'] % 100);
        $this->assertSame(
            StoredOutput::TAIL_BYTE_LIMIT - StoredOutput::TAIL_BYTE_LIMIT % 100,
            200 * 100 - $back['before'],
        );
    }
}
