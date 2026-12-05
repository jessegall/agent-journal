<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ShowProjectedTranscriptSource;

use App\Bus\Command;
use App\Support\Data\RecordIdentity;
use Domain\Chat\Enums\ChatMessageType;

/**
 * Shows a source as a row of a chat a projection already admitted, read as the journal itself; only the mark
 * projection runs it, never a viewer.
 *
 * @extends Command<string>
 */
final readonly class ShowProjectedTranscriptSourceCommand extends Command
{
    public function __construct(
        public string $chatId,
        public RecordIdentity $source,
        public ChatMessageType $type,
    ) {}
}
