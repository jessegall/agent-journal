<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Http\Navigation\Support\Contracts\Events\InboxScopedFact;

/**
 * An entry of an inbox's chat appeared or changed; the open windows of that inbox read it again.
 */
final readonly class ChatMessageChanged implements AgentActivityUpdate, ChatEvent, InboxScopedFact
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId, public string $chatMessageId) {}

    public function scopedInboxId(): string
    {
        return $this->inboxId;
    }
}
