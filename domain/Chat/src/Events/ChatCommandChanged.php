<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use App\Deprecated\Http\Navigation\Support\Contracts\Events\InboxScopedFact;

/**
 * The tool call an agent of a chat runs changed: the chat's members read its running command again, and nothing else
 * of the chat.
 *
 * @deprecated
 */
final readonly class ChatCommandChanged implements ChatEvent, InboxScopedFact, LiveValueChanged
{
    public function __construct(public string $inboxId) {}

    public function eventName(): string
    {
        return PageData::ChatCommand->eventNameFor($this->inboxId);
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
