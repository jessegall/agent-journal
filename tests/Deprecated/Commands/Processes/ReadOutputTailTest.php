<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Deprecated\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\StoredOutput;
use App\Deprecated\Shell\Models\EvidenceRead;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent reads the last lines of a segment's output, and the bytes it was shown are recorded as its read of the run.
 */
#[TestsCommand(ReadOutputTailCommand::class)]
final class ReadOutputTailTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_last_lines_are_shown_and_their_bytes_recorded_as_the_readers(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $lines = ['first', 'second', 'third'];
        $bus = $this->app->make(CommandBus::class);
        $bytes = base64_encode(implode("\n", $lines)."\n");
        $bus->run(new RecordRunChunkCommand(
            $run->id,
            node: 1,
            attempt: 1,
            operation: 'cat',
            stream: OutputStream::Stdout,
            offset: 0,
            bytes: $bytes,
        ));

        $tail = $bus->run(
            new ReadOutputTailCommand($run->id, segment: 1, stream: OutputStream::Stdout, lines: 2),
        )->get();

        $this->assertSame(implode("\n", array_slice($lines, 1)), $tail->text);
        $read = EvidenceRead::query()->sole();
        $this->assertSame(
            [$this->journal->agentCalled('Runner')->id, 6, 18],
            [$read->actor_id, $read->first_byte, $read->end_byte],
        );
    }

    public function test_a_stream_without_a_newline_shows_only_its_last_bytes(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $bytes = str_repeat('a', 20_000).str_repeat('z', StoredOutput::PREVIEW_CHARACTER_LIMIT);
        $bus = $this->app->make(CommandBus::class);
        $bus->run(
            new RecordRunChunkCommand($run->id, node: 1, attempt: 1, operation: 'cat', stream: OutputStream::Stdout, offset: 0, bytes: base64_encode($bytes)),
        );

        $tail = $bus->run(
            new ReadOutputTailCommand($run->id, segment: 1, stream: OutputStream::Stdout, lines: 2),
        )->get();

        $this->assertSame([str_repeat('z', StoredOutput::PREVIEW_CHARACTER_LIMIT), 20_000, strlen($bytes)], [
            $tail->text,
            $tail->before,
            $tail->end,
        ]);
    }

    public function test_an_agent_with_no_project_reads_its_scratch_run_and_the_read_is_recorded(): void
    {
        $run = $this->journal->scratchStart('Scratch')
            ->processRun('Scratch read', 'uname -s')
            ->runningSegment('Scratch read', new SegmentKey(1, 1, 'uname'))
            ->processRunCalled('Scratch read');
        $bus = $this->app->make(CommandBus::class);
        $bus->run(
            new RecordRunChunkCommand($run->id, node: 1, attempt: 1, operation: 'uname', stream: OutputStream::Stdout, offset: 0, bytes: base64_encode("Linux\n")),
        );

        $tail = $bus->run(
            new ReadOutputTailCommand($run->id, segment: 1, stream: OutputStream::Stdout, lines: 1),
        )->get();

        $this->assertSame(
            ['Linux', null],
            [$tail->text, EvidenceRead::query()->withoutGlobalScopes()->sole()->project_id],
        );
    }
}
