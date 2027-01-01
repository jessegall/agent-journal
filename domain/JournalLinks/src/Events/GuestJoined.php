<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A guest joined a chat by a link.
 */
final readonly class GuestJoined implements SharedChatEvent
{
    /**
     * @param  string  $linkId
     * @param  string  $inviterActorId
     * @param  bool  $readsEarlier
     * @param  Option<string>  $inboxId
     */
    public function __construct(
        public string $linkId,
        public string $inviterActorId,
        public bool $readsEarlier,
        public Option $inboxId = new None(),
    ) {}
}
