<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Contracts\StoredOutput as StoredOutputContract;
use App\Processes\Dtos\OutputFrame;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\PartRun;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Support\Collection;

/**
 * Reads a part's stored output afterwards, without ever running its command again:
 * the raw bytes of a stream, its last lines, the offsets of a search, and a bounded preview that escapes control and
 * invalid bytes.
 */
final readonly class StoredOutput implements StoredOutputContract
{
    public const int PREVIEW_CHARACTER_LIMIT = 4_000;

    /**
     * The most bytes at the end of a stream a tail reads, however long its lines are or whether it has any.
     */
    public const int TAIL_BYTE_LIMIT = 8_192;

    public function __construct(private Factory $disks) {}

    /**
     * The bytes of the stream from the first byte, at most this many, read from the chunks that meet the range only,
     * never by putting the whole stream together.
     */
    public function range(PartRun $part, OutputStream $stream, int $firstByte, int $length): string
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);
        $endByte = $firstByte + $length;
        $bytes = '';

        OutputChunk::query()
            ->ofPartRun($part->id)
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

    public function bytes(PartRun $part, OutputStream $stream): string
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);
        $bytes = '';

        OutputChunk::query()
            ->ofPartRun($part->id)
            ->withStream($stream)
            ->chunkById(200, function (Collection $chunks) use ($disk, &$bytes): void {
                foreach ($chunks as $chunk) {
                    $bytes .= (string) $disk->get($chunk->storage_path);
                }
            });

        return $bytes;
    }

    /**
     * The committed chunks of a part from an offset on, in order, as frames a reader takes; it never sees anything
     * but committed bytes.
     *
     * @return list<OutputFrame>
     */
    public function frames(PartRun $part, OutputStream $stream, int $fromOffset): array
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);
        $frames = [];

        OutputChunk::query()
            ->ofPartRun($part->id)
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
     * The last lines of a stream's last bytes, how many bytes come before them and where they end: only the chunks
     * meeting those bytes are read, so a long stream, or one without a newline, never comes whole.
     *
     * @return array{text: string, before: int, end: int}
     */
    public function tail(PartRun $part, OutputStream $stream, int $lines): array
    {
        $end = $part->committedLengthOf($stream);
        $windowStart = max(0, $end - self::TAIL_BYTE_LIMIT);
        $window = rtrim($this->range($part, $stream, $windowStart, $end - $windowStart), "\n");
        $text = implode("\n", array_slice(explode("\n", $window), -$lines));
        $shown = substr($text, -self::PREVIEW_CHARACTER_LIMIT);

        return [
            'text' => $this->preview($shown),
            'before' => $windowStart + strlen($window) - strlen($shown),
            'end' => $windowStart + strlen($window),
        ];
    }

    /**
     * The byte offsets where a text occurs in a stream, at most a thousand.
     *
     * @return list<int>
     */
    public function search(PartRun $part, OutputStream $stream, string $needle): array
    {
        preg_match_all('/'.preg_quote($needle, '/').'/', $this->bytes($part, $stream), $matches, PREG_OFFSET_CAPTURE);

        return array_slice(array_column($matches[0], 1), 0, 1_000);
    }

    /**
     * Text safe to show: control bytes other than newline and tab, and bytes that are not UTF-8, written as \xNN, cut
     * to the preview length.
     */
    public function preview(string $bytes): string
    {
        $escaped = (string) preg_replace_callback('/[\x00-\x08\x0B-\x1F\x7F]/', self::escapedByte(...), $bytes);

        if (! mb_check_encoding($escaped, 'UTF-8')) {
            $escaped = (string) preg_replace_callback('/[\x80-\xFF]/', self::escapedByte(...), $escaped);
        }

        return mb_substr($escaped, 0, self::PREVIEW_CHARACTER_LIMIT);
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
