<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Options\Option;

/**
 * The other journal is back, or goes by another name.
 */
final readonly class JournalHeard implements JournalLinkEvent, SharedChatEvent
{
    /**
     * @param  string  $linkId
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     */
    public function __construct(public string $linkId, public string $actorId, public Option $inboxId) {}
}
