<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Concerns;

use App\Engine\States\Attributes\ForActor;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\Events\TurnReplyWritten;

/**
 * Ends a state that owes an answer to one message of its inbox: once a reply of the agent's turn covered it, the agent
 * answered it on purpose, or the inbox is gone or left. The state keeps its inbox in $inboxId and its end in $isDone.
 */
trait EndsWhenReplied
{
    use ForgetsLeftInboxes;

    /**
     * Whether the agent took the owed message.
     */
    public bool $isTaken = false;

    /**
     * Whether the agent still has to take the owed message, in that inbox.
     */
    public function awaitsTurnIn(string $inboxId): bool
    {
        return $this->inboxId === $inboxId && ! $this->isTaken;
    }

    /**
     * The id of the message the agent owes an answer.
     */
    abstract private function owedMessageId(): string;

    /**
     * Whether an answer on purpose to that message of the inbox is the answer the agent owes.
     */
    abstract private function isAnsweredWith(string $messageId): bool;

    /**
     * Ends the state once the agent ended a turn with a reply in the inbox after it took the owed message.
     *
     * @param  TurnReplyWritten  $event
     * @return list<never>
     */
    #[ForActor('writerId')]
    public function onTurnReplyWritten(TurnReplyWritten $event): array
    {
        if ($this->isCovered($event)) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Whether the reply is this agent's, in the inbox of the owed message it took.
     */
    private function isCovered(TurnReplyWritten $event): bool
    {
        return $event->origin->actorId === $this->actorId
            && $event->inboxId === $this->inboxId
            && $this->isTaken;
    }

    /**
     * Ends the state once the agent answered the owed message.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    #[ForActor('writerId')]
    public function onMessageCreated(MessageCreated $event): array
    {
        $isOwedReply = $event->repliesToMessageId->filter($this->isAnsweredWith(...))->isDefined();

        if ($this->isWrittenByAgent($event) && $isOwedReply) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Whether the agent wrote the message, in the inbox of this state.
     *
     * @param  MessageCreated  $event
     * @return bool
     */
    private function isWrittenByAgent(MessageCreated $event): bool
    {
        return $event->writerId === $this->actorId && $event->inboxId === $this->inboxId;
    }

    /**
     * Notes that the agent took the owed message.
     *
     * @param  MessageRead  $event
     * @return list<never>
     */
    #[ForActor('readerId')]
    public function onMessageRead(MessageRead $event): array
    {
        $this->isTaken = $this->isTaken || $this->owesAs($event->readerId, $event->messageId);

        return [];
    }

    /**
     * Notes that the owed message waits for the agent again.
     *
     * @param  MessageReaderRemoved  $event
     * @return list<never>
     */
    #[ForActor('readerId')]
    public function onMessageReaderRemoved(MessageReaderRemoved $event): array
    {
        $this->isTaken = $this->isTaken && ! $this->owesAs($event->readerId, $event->messageId);

        return [];
    }

    /**
     * Whether the reader is this agent and the message the one it owes an answer.
     */
    private function owesAs(string $readerId, string $messageId): bool
    {
        return $readerId === $this->actorId && $this->isOwedMessage($messageId);
    }

    /**
     * Whether the id is the one of the owed message.
     */
    private function isOwedMessage(string $messageId): bool
    {
        return $messageId === $this->owedMessageId();
    }

    /**
     * Ends the state when its inbox is gone or the agent left it.
     */
    private function forgetInbox(string $inboxId): void
    {
        if ($inboxId === $this->inboxId) {
            $this->isDone = true;
        }
    }
}
