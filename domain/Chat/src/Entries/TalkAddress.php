<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use Domain\Chat\Http\Requests\AgentMessagesRequest;

/**
 * Where a talk between agents opens beside a chat. It names no host, so a page finds it in its own address.
 */
final readonly class TalkAddress
{
    /**
     * What the agents write each other in the inbox, at the message.
     */
    public static function ofAgents(string $chatId, string $inboxId, string $messageId): string
    {
        return route('chats.agent-messages.show', [
            'inbox' => $chatId,
            'record' => $inboxId,
            AgentMessagesRequest::OPENED_MESSAGE => $messageId,
        ], absolute: false);
    }

    /**
     * The child agent itself, as it opens beside the chat.
     */
    public static function ofStarted(string $chatId, string $agentId): string
    {
        return route('chats.subagents.show', [
            'inbox' => $chatId,
            'record' => $agentId,
        ], absolute: false);
    }

    /**
     * What the agent of the chat and its child agent write each other, at the mark of one of their messages.
     */
    public static function ofChild(string $chatId, string $agentId, string $markId): string
    {
        return route('chats.subagents.chat', [
            'inbox' => $chatId,
            'record' => $agentId,
            AgentMessagesRequest::OPENED_MESSAGE => $markId,
        ], absolute: false);
    }
}
