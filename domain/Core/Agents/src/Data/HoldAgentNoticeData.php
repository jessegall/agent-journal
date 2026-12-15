<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;

/**
 * Work that waits for an agent in a place of its own: what it is about and what the agent is sent.
 */
final class HoldAgentNoticeData extends JournalData
{
    public function __construct(
        public readonly string $source,
        public readonly string $text,
        public readonly string|null $inboxId = null,
    ) {}
}
