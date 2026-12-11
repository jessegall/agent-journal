<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Inboxes\Events\MessageCreated;

/**
 * Marks an agent's turn done once it writes its reply in a chat, so the mark follows the reply.
 */
final readonly class MarkAnsweredTurn
{
    public function __construct(private ChatStore $chats) {}

    /**
     * Creates the done mark after an agent's message, unless its turn was stopped; a message of anyone else gets none.
     */
    public function handle(MessageCreated $created): void
    {
        $isAgentReply = $this->chats->isAgent($created->writerId);
        $isStopped = $this->chats->isTurnStoppedIn($created->inboxId);

        $endsTurn = $isAgentReply && ! $isStopped;

        if ($endsTurn) {
            $mark = new CreateChatMarkData($created->inboxId, ChatMarkType::Done);
            $this->chats->createMark($created->writerId, $mark);
        }
    }
}
