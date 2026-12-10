<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use App\Deprecated\Http\Navigation\Support\Contracts\Events\InboxScopedFact;

/**
 * A member's receipt changed what a chat counts as unread: the chat's members read their unread count again, and
 * nothing else of the chat.
 *
 * @deprecated
 */
final readonly class ChatUnreadChanged implements ChatEvent, InboxScopedFact, LiveValueChanged
{
    public function __construct(public string $inboxId) {}

    public function eventName(): string
    {
        return PageData::ChatUnread->eventNameFor($this->inboxId);
    }

    public function scopedInboxId(): string
    {
        return $this->inboxId;
    }

    /**
     * @return array<string, never>
     */
    public function deliveredProps(): array
    {
        return [];
    }
}
