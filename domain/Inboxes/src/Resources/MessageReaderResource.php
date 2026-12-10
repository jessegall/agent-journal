<?php

declare(strict_types=1);

namespace Domain\Inboxes\Resources;

use Spatie\LaravelData\Data;

/**
 * A reader of a message as it is sent out.
 */
final class MessageReaderResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $messageId,
        public readonly string $actorKey,
    ) {}
}
