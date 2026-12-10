<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Deprecated\Http\Navigation\Support\Contracts\Events\InboxScopedFact;

/**
 * A source docked in a chat changed. Raised after the commit; the members of that chat read its dock again.
 *
 * @deprecated
 */
final readonly class DockedSourceChanged implements AgentActivityUpdate, ChatEvent, InboxScopedFact
{
    public function __construct(public string $inboxId) {}

    public function scopedInboxId(): string
    {
        return $this->inboxId;
    }
}
