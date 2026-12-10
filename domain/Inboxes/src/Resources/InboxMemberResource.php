<?php

declare(strict_types=1);

namespace Domain\Inboxes\Resources;

use Spatie\LaravelData\Data;

/**
 * A member of an inbox as it is sent out.
 */
final class InboxMemberResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorKey,
    ) {}
}
