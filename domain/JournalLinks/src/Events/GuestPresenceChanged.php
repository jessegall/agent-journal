<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A guest opened or closed the page of a chat.
 */
final readonly class GuestPresenceChanged implements SharedChatEvent
{
    /**
     * @param  string  $linkId
     * @param  Option<string>  $inboxId
     */
    public function __construct(public string $linkId, public Option $inboxId = new None()) {}
}
