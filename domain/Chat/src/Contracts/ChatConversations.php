<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Http;
use Domain\Chat\Http\Conversation;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The conversations of chats, for a page of another domain that shows one.
 */
#[Scoped]
#[Bind(Http\ChatConversations::class)]
interface ChatConversations
{
    /**
     * The conversation of the chat of the inbox for the viewer; not found when they may not see it.
     */
    public function of(string $inboxId): Conversation;
}
