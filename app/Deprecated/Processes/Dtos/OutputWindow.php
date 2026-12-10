<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Resources\OutputChunkResource;
use Illuminate\Contracts\Filesystem\Filesystem;
use Spatie\LaravelData\Dto;

/**
 * A stretch of one stream of a segment's stored output: the bytes from its start up to, not including, its end, and
 * the chunks that hold them, in order.
 *
 * @deprecated
 */
final class OutputWindow extends Dto
{
    /**
     * The most bytes at the end of a stream a tail reads, however long its lines are or whether it has any.
     */
    public const int TAIL_BYTE_LIMIT = 16_384;

    /**
     * @param  iterable<OutputChunkResource>  $chunks
     */
    public function __construct(
        public readonly OutputStream $stream,
        public readonly int $start,
        public readonly int $end,
        public readonly iterable $chunks,
    ) {}

    /**
     * Where the window of a tail that ends at this byte starts.
     */
    public static function tailStartBefore(int $endByte): int
    {
        return max(0, $endByte - self::TAIL_BYTE_LIMIT);
    }

    /**
     * The window's bytes read from the disk its chunks are stored on, chunk by chunk, never the whole stream at once.
     */
    public function bytesFrom(Filesystem $disk): string
    {
        $bytes = '';

        foreach ($this->chunks as $chunk) {
            $first = max($this->start - $chunk->offset, 0);
            $last = min($this->end - $chunk->offset, $chunk->length);
            $stored = (string) $disk->get($chunk->storagePath);
            $bytes .= substr($stored, $first, $last - $first);
        }

        return $bytes;
    }
}
