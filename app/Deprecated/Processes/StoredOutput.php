<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Processes\Dtos\OutputFrame;
use App\Deprecated\Processes\Dtos\OutputWindow;
use Illuminate\Contracts\Filesystem\Factory;
use App\Deprecated\Processes\OutputRecorder;

/**
 * Reads a segment's stored output afterwards, without ever running its command again:
 * the raw bytes of a stream, its last lines, the offsets of a search, and a bounded preview that escapes control and
 * invalid bytes.
 *
 * @deprecated
 */
final readonly class StoredOutput
{
    public const int PREVIEW_CHARACTER_LIMIT = 4_000;

    public function __construct(private Factory $disks) {}

    /**
     * The bytes of the window, read from its chunks only, never by putting the whole stream together.
     */
    public function bytesOf(OutputWindow $window): string
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);

        return $window->bytesFrom($disk);
    }

    /**
     * The window's chunks, in order, as frames a reader takes; it never sees anything but committed bytes.
     *
     * @return list<OutputFrame>
     */
    public function framesOf(OutputWindow $window): array
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);
        $frames = [];

        foreach ($window->chunks as $chunk) {
            $frames[] = new OutputFrame($window->stream, $chunk->offset, (string) $disk->get($chunk->storagePath));
        }

        return $frames;
    }

    /**
     * The last lines of the window, how many bytes come before them and where they end: a line the window cuts at
     * its start is left out unless it is the only one.
     *
     * @return array{text: string, before: int, end: int}
     */
    public function lastLinesOf(OutputWindow $window, int $lines): array
    {
        $text = rtrim($this->bytesOf($window), "\n");
        $cutLineEnd = $this->cutLineEnd($text, $window->start);
        $wholeLines = substr($text, $cutLineEnd);
        $lastLines = $this->lastLinesIn($wholeLines, $lines);
        $end = $window->start + strlen($text);

        return [
            'text' => $this->escapedLines($lastLines),
            'before' => $end - strlen($lastLines),
            'end' => $end,
        ];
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

        if (! $this->hasUtf8Output($escaped)) {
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
    private function lastLinesIn(string $text, int $count): string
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
     * Where the line a window cuts at its start ends, past its newline: nothing is cut when the window starts the
     * stream or holds one line only.
     */
    private function cutLineEnd(string $window, int $windowStart): int
    {
        $firstNewline = strpos($window, "\n");

        if ($this->hasNoInitialPartialLine($windowStart, $firstNewline)) {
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

    private function hasUtf8Output(string $escaped): bool
    {
        return (bool) (mb_check_encoding($escaped, 'UTF-8'));
    }

    /** @phpstan-assert-if-false !=false $firstNewline */
    private function hasNoInitialPartialLine(int $windowStart, int|false $firstNewline): bool
    {
        return $windowStart === 0 || $firstNewline === false;
    }
}
