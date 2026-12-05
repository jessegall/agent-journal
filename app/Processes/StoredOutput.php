<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Contracts\StoredOutput as StoredOutputContract;
use App\Processes\Dtos\OutputFrame;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\SegmentRun;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Support\Collection;

/**
 * Reads a segment's stored output afterwards, without ever running its command again:
 * the raw bytes of a stream, its last lines, the offsets of a search, and a bounded preview that escapes control and
 * invalid bytes.
 */
final readonly class StoredOutput implements StoredOutputContract
{
    public const int PREVIEW_CHARACTER_LIMIT = 4_000;

    /**
     * The most bytes at the end of a stream a tail reads, however long its lines are or whether it has any.
     */
    public const int TAIL_BYTE_LIMIT = 16_384;

    public function __construct(private Factory $disks) {}

    /**
     * The bytes of the stream from the first byte, at most this many, read from the chunks that meet the range only,
     * never by putting the whole stream together.
     */
    public function range(SegmentRun $segment, OutputStream $stream, int $firstByte, int $length): string
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);
        $endByte = $firstByte + $length;
        $bytes = '';

        OutputChunk::query()
            ->ofSegmentRun($segment->id)
            ->withStream($stream)
            ->meetingRange($firstByte, $endByte)
            ->chunkById(200, function (Collection $chunks) use ($disk, &$bytes, $firstByte, $endByte): void {
                foreach ($chunks as $chunk) {
                    $start = max($firstByte - $chunk->offset, 0);
                    $end = min($endByte - $chunk->offset, $chunk->length);
                    $bytes .= substr((string) $disk->get($chunk->storage_path), $start, $end - $start);
                }
            }, 'offset');

        return $bytes;
    }

    public function bytes(SegmentRun $segment, OutputStream $stream): string
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);
        $bytes = '';

        OutputChunk::query()
            ->ofSegmentRun($segment->id)
            ->withStream($stream)
            ->chunkById(200, function (Collection $chunks) use ($disk, &$bytes): void {
                foreach ($chunks as $chunk) {
                    $bytes .= (string) $disk->get($chunk->storage_path);
                }
            });

        return $bytes;
    }

    /**
     * The committed chunks of a segment from an offset on, in order, as frames a reader takes; it never sees anything
     * but committed bytes.
     *
     * @return list<OutputFrame>
     */
    public function frames(SegmentRun $segment, OutputStream $stream, int $fromOffset): array
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);
        $frames = [];

        OutputChunk::query()
            ->ofSegmentRun($segment->id)
            ->withStream($stream)
            ->fromOffset($fromOffset)
            ->chunkById(200, function (Collection $chunks) use ($disk, $stream, &$frames): void {
                foreach ($chunks as $chunk) {
                    $frames[] = new OutputFrame($stream, $chunk->offset, (string) $disk->get($chunk->storage_path));
                }
            });

        return $frames;
    }

    /**
     * The last lines of a stream, how many bytes come before them and where they end.
     *
     * @return array{text: string, before: int, end: int}
     */
    public function tail(SegmentRun $segment, OutputStream $stream, int $lines): array
    {
        return $this->linesBefore($segment, $stream, $segment->committedLengthOf($stream), $lines);
    }

    /**
     * The last lines that end before a byte of a stream, how many bytes come before them and where they end: only the
     * chunks meeting the window before that byte are read, and a line the window cuts at its start is left out unless
     * it is the only one.
     *
     * @return array{text: string, before: int, end: int}
     */
    public function linesBefore(SegmentRun $segment, OutputStream $stream, int $endByte, int $lines): array
    {
        $windowStart = max(0, $endByte - self::TAIL_BYTE_LIMIT);
        $window = rtrim($this->range($segment, $stream, $windowStart, $endByte - $windowStart), "\n");
        $cutLineEnd = $this->cutLineEnd($window, $windowStart);
        $wholeLines = substr($window, $cutLineEnd);
        $text = $this->lastLinesOf($wholeLines, $lines);
        $end = $windowStart + strlen($window);

        return [
            'text' => $this->escapedLines($text),
            'before' => $end - strlen($text),
            'end' => $end,
        ];
    }

    /**
     * The text of a stream from a byte to its committed end, at most a window of it cut after its last whole line,
     * whether its last line still waits for its newline, and where the next read starts: that line's start while it
     * waits, else where this read stopped.
     *
     * @return array{text: string, isLastLineOpen: bool, next: int}
     */
    public function linesFrom(SegmentRun $segment, OutputStream $stream, int $startByte): array
    {
        $committedEnd = $segment->committedLengthOf($stream);
        $windowEnd = min($committedEnd, $startByte + self::TAIL_BYTE_LIMIT);
        $window = $this->range($segment, $stream, $startByte, max(0, $windowEnd - $startByte));
        $text = $this->wholeLinesOf($window, $windowEnd < $committedEnd);
        $isLastLineOpen = $text !== '' && ! str_ends_with($text, "\n");

        return [
            'text' => $this->escapedLines(rtrim($text, "\n")),
            'isLastLineOpen' => $isLastLineOpen,
            'next' => $startByte + $this->nextStartIn($text, $isLastLineOpen),
        ];
    }

    /**
     * Where the last line of a stream starts while it has no newline yet, else the stream's end: the place a later read
     * of the stream starts, so that line is read again whole.
     */
    public function openLineStart(SegmentRun $segment, OutputStream $stream): int
    {
        $end = $segment->committedLengthOf($stream);

        if ($end === 0 || $this->range($segment, $stream, $end - 1, 1) === "\n") {
            return $end;
        }

        return $this->linesBefore($segment, $stream, $end, 1)['before'];
    }

    /**
     * The byte offsets where a text occurs in a stream, at most a thousand.
     *
     * @return list<int>
     */
    public function search(SegmentRun $segment, OutputStream $stream, string $needle): array
    {
        preg_match_all('/'.preg_quote($needle, '/').'/', $this->bytes($segment, $stream), $matches, PREG_OFFSET_CAPTURE);

        $offsets = array_column($matches[0], 1);

        return array_slice($offsets, 0, 1_000);
    }

    /**
     * Text safe to show: control bytes other than newline and tab, and bytes that are not UTF-8, written as \xNN, cut
     * to the preview length.
     */
    public function preview(string $bytes): string
    {
        return mb_substr($this->escaped($bytes), 0, self::PREVIEW_CHARACTER_LIMIT);
    }

    /**
     * Control bytes other than newline and tab, and bytes that are not UTF-8, written as \xNN.
     */
    private function escaped(string $bytes): string
    {
        $escaped = (string) preg_replace_callback('/[\x00-\x08\x0B-\x1F\x7F]/', self::escapedByte(...), $bytes);

        if (! mb_check_encoding($escaped, 'UTF-8')) {
            return (string) preg_replace_callback('/[\x80-\xFF]/', self::escapedByte(...), $escaped);
        }

        return $escaped;
    }

    /**
     * Each line of a text escaped on its own, so a character cut at the text's end spoils only its own line.
     */
    private function escapedLines(string $text): string
    {
        return implode("\n", array_map($this->escaped(...), explode("\n", $text)));
    }

    /**
     * A text whose first line keeps only its last bytes when it is longer than a preview, so one long line never fills
     * a read; the lines after it stay whole.
     */
    private function lastLinesOf(string $text, int $count): string
    {
        $lines = explode("\n", $text);
        $tail = array_slice($lines, -$count);
        $selected = implode("\n", $tail);

        return $this->shortFirstLine($selected);
    }

    private function shortFirstLine(string $text): string
    {
        $firstLineLength = strcspn($text, "\n");

        if ($firstLineLength <= self::PREVIEW_CHARACTER_LIMIT) {
            return $text;
        }

        return substr($text, $firstLineLength - self::PREVIEW_CHARACTER_LIMIT);
    }

    /**
     * Where in a read text the next read starts: the start of its last line while that line waits for its newline,
     * else the text's end.
     */
    private function nextStartIn(string $text, bool $isLastLineOpen): int
    {
        if (! $isLastLineOpen) {
            return strlen($text);
        }

        $lastNewline = strrpos($text, "\n");

        if ($lastNewline === false) {
            return 0;
        }

        return $lastNewline + 1;
    }

    /**
     * A window cut after its last newline when more of the stream follows it, so a read never ends inside a line.
     */
    private function wholeLinesOf(string $window, bool $isFollowed): string
    {
        $lastNewline = strrpos($window, "\n");

        if (! $isFollowed || $lastNewline === false) {
            return $window;
        }

        return substr($window, 0, $lastNewline + 1);
    }

    /**
     * Where the line a window cuts at its start ends, past its newline: nothing is cut when the window starts the
     * stream or holds one line only.
     */
    private function cutLineEnd(string $window, int $windowStart): int
    {
        $firstNewline = strpos($window, "\n");

        if ($windowStart === 0 || $firstNewline === false) {
            return 0;
        }

        return $firstNewline + 1;
    }

    /**
     * A matched byte written as its hex escape, such as \x1B.
     *
     * @param  array<int, string>  $byte
     */
    private static function escapedByte(array $byte): string
    {
        return sprintf('\x%02X', ord($byte[0]));
    }
}
