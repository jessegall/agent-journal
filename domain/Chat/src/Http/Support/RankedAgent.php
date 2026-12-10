<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

/**
 * One agent of the chat list in its place: its chat with the viewer, when they have one, and when that chat last
 * moved, as the database wrote the time, so the next page starts exactly after it.
 *
 * @deprecated
 */
final readonly class RankedAgent
{
    public function __construct(
        public string $agentId,
        public string|null $inboxId = null,
        public string|null $lastActiveAt = null,
        public string|null $chatName = null,
    ) {}
}
