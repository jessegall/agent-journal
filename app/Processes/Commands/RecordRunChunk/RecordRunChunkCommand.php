<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunChunk;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Processes\Enums\OutputStream;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * Stores one chunk of a segment's spooled output once, given as its base64 bytes at its offset, its file before its row, and answers the stream's stored end in bytes; a
 * chunk the journal already holds stores nothing and answers the end it has.
 *
 * @extends ProcessCommand<int>
 */
#[HandledBy(RecordRunChunkHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
#[CommandEntryAttribute(CommandEntry::Application, 'watched process supervisor')]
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
