<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Bus\Contracts\CommandBus;
use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Dtos\PartKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\PartRun;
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
            ->runningPart('Read', new PartKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $bus = $this->app->make(CommandBus::class);

        foreach ([0 => 'hello ', 6 => 'world', 11 => '!!'] as $from => $text) {
            $bus->run(
                new RecordRunChunkCommand($run->id, 1, 1, 'cat', OutputStream::Stdout, $from, base64_encode($text)),
            );
        }

        $part = PartRun::findLatestAttemptAt($run, 1);
        $output = $this->app->make(StoredOutput::class);

        $this->assertSame(
            ['lo wo', 'd!!', ''],
            [
                $output->range($part, OutputStream::Stdout, 3, 5),
                $output->range($part, OutputStream::Stdout, 10, 100),
                $output->range($part, OutputStream::Stdout, 13, 5),
            ],
        );
    }
}
