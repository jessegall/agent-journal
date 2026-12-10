<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Exceptions\ChunkRefused;
use App\Deprecated\Processes\Exceptions\OutputStorageFailed;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\File;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The runner sends a segment's output in chunks at their offset, and the journal answers how far it has kept; a chunk
 * sent again at an offset already kept adds nothing.
 */
#[TestsCommand(RecordRunChunkCommand::class)]
final class RecordRunChunkTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    public function test_a_chunk_a_crashed_attempt_left_is_taken_only_with_the_same_bytes(): void
    {
        $root = $this->useTemporaryFolderFor(RootFolder::ProcessOutput);
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $folder = "{$root}/{$run->id}/{$this->journal->segmentOf('Read', 1)->id}/stdout";
        File::makeDirectory($folder, 0o700, true);
        File::put($folder.'/'.str_pad('0', 20, '0', STR_PAD_LEFT).'.chunk', 'hello ');
        File::put($folder.'/'.str_pad('6', 20, '0', STR_PAD_LEFT).'.chunk', 'other');
        $bus = $this->app->make(CommandBus::class);
        $chunk = fn (int $offset, string $text) => $bus->run(
            new RecordRunChunkCommand(
                $run->id,
                node: 1,
                attempt: 1,
                operation: 'cat',
                stream: OutputStream::Stdout,
                offset: $offset,
                bytes: base64_encode($text),
            ),
        )->get();

        $this->assertSame(6, $chunk(0, 'hello '));
        $this->assertThrows(fn () => $chunk(6, 'world'), OutputStorageFailed::class);
        $this->assertSame(6, $chunk(0, 'hello '));
    }

    public function test_chunks_are_kept_in_order_and_a_resent_one_adds_nothing(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $bus = $this->app->make(CommandBus::class);
        $chunk = fn (int $offset, string $text) => $bus->run(
            new RecordRunChunkCommand(
                $run->id,
                node: 1,
                attempt: 1,
                operation: 'cat',
                stream: OutputStream::Stdout,
                offset: $offset,
                bytes: base64_encode($text),
            ),
        )->get();

        $this->assertSame(6, $chunk(0, 'hello '));
        $this->assertSame(11, $chunk(6, 'world'));
        $this->assertSame(11, $chunk(0, 'hello '));
    }

    public function test_a_resent_chunk_that_reaches_past_the_held_bytes_adds_only_its_new_tail(): void
    {
        $chunk = $this->chunkOfRun();

        $chunk(0, 'hello ');

        $this->assertSame([11, 14], [$chunk(0, 'hello world'), $chunk(6, 'world!!!')]);
    }

    public function test_a_chunk_after_a_gap_or_with_broken_bytes_is_refused(): void
    {
        $chunk = $this->chunkOfRun();
        $chunk(0, 'hello ');

        $this->assertThrows(fn () => $chunk(9, 'late'), ChunkRefused::class);
        $this->assertThrows(fn () => $chunk(6, null), ChunkRefused::class);
        $this->assertSame(11, $chunk(6, 'world'));
    }

    /**
     * Sends a chunk of a running segment's output at an offset; null sends bytes that are not base64.
     *
     * @return callable(int, string|null): int
     */
    private function chunkOfRun(): callable
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $bus = $this->app->make(CommandBus::class);

        return fn (int $offset, string|null $text = null) => $bus->run(new RecordRunChunkCommand(
            $run->id,
            node: 1,
            attempt: 1,
            operation: 'cat',
            stream: OutputStream::Stdout,
            offset: $offset,
            bytes: $text === null ? '%%%' : base64_encode($text),
        ))->get();
    }
}
