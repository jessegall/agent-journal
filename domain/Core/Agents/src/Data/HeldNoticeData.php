<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A notice that waits for an agent's next turn or tool: its text, and for one about a message where that stands.
 */
final class HeldNoticeData extends JournalData
{
    /**
     * @param  string  $text
     * @param  Option<string>  $inboxId  the inbox of the message it is about; none for other work
     * @param  Option<int>  $version  the version of that message the text holds; none for other work
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $inboxId = new None(),
        public readonly Option $version = new None(),
    ) {}

    /**
     * Whether it is about a message in the inbox.
     */
    public function isIn(string $inboxId): bool
    {
        return $this->inboxId->select($inboxId)->isDefined();
    }
}
