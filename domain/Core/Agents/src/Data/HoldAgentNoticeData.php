<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Work that waits for an agent in a place of its own: what it is about and what the agent is sent.
 */
final class HoldAgentNoticeData extends JournalData
{
    /**
     * @param  string  $source
     * @param  string  $text
     * @param  Option<string>  $inboxId
     */
    public function __construct(
        public readonly string $source,
        public readonly string $text,
        #[Ulid]
        public readonly Option $inboxId = new None(),
    ) {}
}
