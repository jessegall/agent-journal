<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Reads;

use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Data\EarlierOutputData;
use Domain\Chat\Data\RunInput;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Http\Loaders\EarlierOutputLoader;
use Domain\Chat\Http\Loaders\TerminalOutputLoader;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;

/**
 * A terminal scrolled to its top reads the lines before those it shows, a page at a time, until the output's start.
 */
#[TestsRead(EarlierOutputLoader::class)]
final class EarlierOutputLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_lines_before_the_newest_hundred_arrive_until_the_start(): void
    {
        $run = $this->printingRun([OutputStream::Stdout->value => range(1, 150)]);

        $newest = $this->newest($run->id);
        $earlier = $this->earlierBefore($newest);

        $this->assertSame($this->numbers(51, 150), $newest->lines());
        $this->assertSame($this->numbers(1, 50), $earlier->lines());
        $this->assertNull($earlier->earlier);
    }

    public function test_reading_back_moves_from_the_errors_into_the_output_before_them(): void
    {
        $run = $this->printingRun([
            OutputStream::Stdout->value => range(1, 50),
            OutputStream::Stderr->value => range(101, 180),
        ]);

        $newest = $this->newest($run->id);
        $earlier = $this->earlierBefore($newest);

        $this->assertSame([...$this->numbers(31, 50), ...$this->numbers(101, 180)], $newest->lines());
        $this->assertSame([OutputStream::Stdout, OutputStream::Stderr], [$newest->blocks[0]->stream, $newest->blocks[1]->stream]);
        $this->assertSame($this->numbers(1, 30), $earlier->lines());
        $this->assertSame(OutputStream::Stdout, $earlier->blocks[0]->stream);
        $this->assertNull($earlier->earlier);
    }

    /**
     * A run of the owner's agent that printed these numbers, one a line, on each stream.
     *
     * @param  array<string, list<int>>  $printed
     */
    private function printingRun(array $printed): ProcessRun
    {
        $run = $this->journal->owner()->agent('Builder')->actAs('Builder')
            ->processRun('Count', 'seq 150')
            ->runningSegment('Count', new SegmentKey(1, 1, 'seq'))
            ->processRunCalled('Count');

        foreach ($printed as $stream => $numbers) {
            $text = implode("\n", $numbers)."\n";
            $chunk = new RecordRunChunkCommand($run->id, 1, 1, 'seq', OutputStream::from($stream), 0, base64_encode($text));
            $this->journal->run($chunk);
        }

        $this->journal->actAs('Owner');

        return $run;
    }

    private function newest(string $runId): TerminalOutputData
    {
        return $this->app->make(TerminalOutputLoader::class)(RunInput::validateAndCreate(['runId' => $runId]));
    }

    private function earlierBefore(TerminalOutputData $shown): TerminalOutputData
    {
        $this->assertNotNull($shown->earlier);
        $earlier = EarlierOutputData::validateAndCreate($shown->earlier->toArray());

        return $this->app->make(EarlierOutputLoader::class)($earlier);
    }

    /**
     * @return list<string>
     */
    private function numbers(int $first, int $last): array
    {
        return array_map(strval(...), range($first, $last));
    }
}
