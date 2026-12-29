<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps the chats this request is starting, which no page can have open yet.
 */
#[Scoped]
final class ChatsBeingStarted
{
    /**
     * @var array<string, true>
     */
    private array $inboxIds = [];

    /**
     * Keeps the chat as one being started.
     */
    public function add(string $inboxId): void
    {
        $this->inboxIds[$inboxId] = true;
    }

    /**
     * Whether this request is starting the chat.
     */
    public function includes(string $inboxId): bool
    {
        return isset($this->inboxIds[$inboxId]);
    }
}
