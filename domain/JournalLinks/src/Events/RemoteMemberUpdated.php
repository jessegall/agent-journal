<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Someone of the other journal goes by another name, or is back.
 */
final readonly class RemoteMemberUpdated implements JournalLinkEvent, SharedChatEvent
{
    /**
     * @param  string  $linkId
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     */
    public function __construct(
        public string $linkId,
        public string $actorId,
        public Option $inboxId = new None(),
    ) {}
}
