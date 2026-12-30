<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

/**
 * A record went from one actor to another.
 */
final readonly class RecordTransferred implements RecordShareEvent, RecordTransferEvent
{
    public function __construct(
        public string $transferId,
        public string $record,
        public string $giverId,
        public string $receiverId,
    ) {}
}
