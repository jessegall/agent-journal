<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Reads;

use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use Domain\Chat\Data\LaterOutputData;
use Domain\Chat\Data\RunInput;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Http\Loaders\LaterOutputLoader;
use Domain\Chat\Http\Loaders\TerminalOutputLoader;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;

/**
 * A terminal told that its run printed more reads only the lines after its cursor, and a line still waiting for its
 * newline comes again whole once it has one.
 */
#[TestsRead(LaterOutputLoader::class)]
final class LaterOutputLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_only_the_lines_after_the_cursor_arrive_and_an_open_line_comes_again_whole(): void
    {
        $run = $this->journal->owner()->agent('Builder')->actAs('Builder')
            ->processRun('Count', 'seq 5')
            ->runningSegment('Count', new SegmentKey(1, 1, 'seq'))
            ->processRunCalled('Count');
        $this->print($run->id, 0, "1\n2\n");
        $this->journal->actAs('Owner');
        $shown = $this->app->make(TerminalOutputLoader::class)(RunInput::validateAndCreate(['runId' => $run->id]));

        $this->journal->actAs('Builder');
        $this->print($run->id, 4, "3\n4");
        $this->journal->actAs('Owner');
        $first = $this->after($shown);

        $this->journal->actAs('Builder');
        $this->print($run->id, 7, "\n5\n");
        $this->journal->actAs('Owner');
        $second = $this->after($first);

        $this->assertSame(['1', '2'], $shown->lines());
        $this->assertSame(['3', '4'], $first->lines());
        $this->assertTrue($first->blocks[0]->isLastLineOpen);
        $this->assertSame(['4', '5'], $second->lines());
        $this->assertFalse($second->blocks[0]->isLastLineOpen);
    }

    private function print(string $runId, int $offset, string $text): void
    {
        $bytes = base64_encode($text);
        $this->journal->run(new RecordRunChunkCommand($runId, 1, 1, 'seq', OutputStream::Stdout, $offset, $bytes));
    }

    private function after(TerminalOutputData $shown): TerminalOutputData
    {
        $this->assertNotNull($shown->later);
        $later = LaterOutputData::validateAndCreate($shown->later->toArray());

        return $this->app->make(LaterOutputLoader::class)($later);
    }
}
