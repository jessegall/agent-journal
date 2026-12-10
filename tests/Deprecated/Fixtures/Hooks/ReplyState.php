<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\Deprecated\States\ReplyMessageState;
use App\Deprecated\States\StartPayloads\ReplyMessageStart;
use App\Deprecated\States\Data\ReplyBudget;
use Tests\Deprecated\Support\TestActorFactory;

/**
 * Answering states of agent 2 in chat 1 for stack tests: one that holds the agent to answer a message at once, and one
 * whose message the agent has answered.
 */
final class ReplyState
{
    public const string CHAT = 'chat-1';

    private const string REPLIED_MESSAGE = 'answered-message';

    public static function holding(string $messageId): ReplyMessageState
    {
        return self::stateFor($messageId);
    }

    public static function replied(): ReplyMessageState
    {
        $state = self::stateFor(self::REPLIED_MESSAGE);
        $state->onMessageSent(new MessageSent('reply', self::CHAT, 2, self::REPLIED_MESSAGE, TestActorFactory::agentIdentity(2)));

        return $state;
    }

    private static function stateFor(string $messageId): ReplyMessageState
    {
        return new ReplyMessageState(new ReplyMessageStart(new Message()->forceFill(['id' => $messageId, 'number' => 1, 'inbox_id' => self::CHAT]), TestActorFactory::agentIdentity(2)->id), new ReplyBudget(0));
    }
}
