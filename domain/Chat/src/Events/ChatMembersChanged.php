<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use App\Deprecated\Http\Navigation\Support\Contracts\Events\InboxScopedFact;

/**
 * An actor joined or left a chat: the members it has now read its members again, and nothing else of the chat.
 *
 * @deprecated
 */
final readonly class ChatMembersChanged implements ChatEvent, InboxScopedFact, LiveValueChanged
{
    public function __construct(public string $inboxId) {}

    public function eventName(): string
    {
        return PageData::ChatMembers->eventNameFor($this->inboxId);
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
