<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Messages written here arrived in the other journal.
 */
final readonly class LinkedMessagesDelivered implements JournalLinkEvent, SharedChatEvent
{
    /**
     * @param  string  $linkId
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     */
    public function __construct(public string $linkId, public string $actorId, public Option $inboxId = new None()) {}
}
