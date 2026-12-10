<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordRunChunk;

use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\ProcessCommand;

/**
 * Stores one chunk of a segment's spooled output once, given as its base64 bytes at its offset, its file before its row, and answers the stream's stored end in bytes; a
 * chunk the journal already holds stores nothing and answers the end it has.
 *
 * @extends ProcessCommand<int>
 *
 * @deprecated
 */
final readonly class RecordRunChunkCommand extends ProcessCommand
{
    public function __construct(
        public string $processRunId,
        public OutputStream $stream,
        public int $node,
        public int $attempt,
        public string $operation,
        public int $offset,
        public string $bytes,
    ) {}
}
