<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Http\Navigation\Support\Contracts\Events\InboxScopedFact;

/**
 * A source docked in a chat changed. Raised after the commit; the members of that chat read its dock again.
 */
final readonly class DockedSourceChanged implements ChatEvent, ClientUpdate, InboxScopedFact
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId) {}

    public function scopedInboxId(): string
    {
        return $this->inboxId;
    }
}
