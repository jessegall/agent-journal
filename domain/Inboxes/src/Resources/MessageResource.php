<?php

declare(strict_types=1);

namespace Domain\Inboxes\Resources;

use Spatie\LaravelData\Data;

/**
 * A message as it is sent out.
 */
final class MessageResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorKey,
        public readonly int $number,
        public readonly string $body,
        public readonly string|null $answersMessageId,
    ) {}
}
