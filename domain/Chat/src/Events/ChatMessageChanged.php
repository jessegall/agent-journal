<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use App\Deprecated\Http\Navigation\Support\Contracts\Events\InboxScopedFact;
use Domain\Chat\Http\Enums\ChatPageData;

/**
 * An entry of an inbox's chat appeared or changed; the open windows of that inbox read their messages again, and
 * nothing else of the chat.
 *
 * @deprecated
 */
final readonly class ChatMessageChanged implements ChatEvent, InboxScopedFact, LiveValueChanged
{
    public function __construct(public string $inboxId, public string $chatMessageId) {}

    public function eventName(): string
    {
        return ChatPageData::Messages->eventNameFor($this->inboxId);
    }

    public function scopedInboxId(): string
    {
        return $this->inboxId;
    }

    /**
     * The entry that changed is the chat's latest change, so the page takes its id as it is.
     *
     * @return array{latestChatMessageId: string}
     */
    public function deliveredProps(): array
    {
        return ['latestChatMessageId' => $this->chatMessageId];
    }
}
