<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Concerns;

use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\Events\TurnReplyWritten;

/**
 * Ends a state that owes an answer to one message of its inbox: once a reply of the agent's turn covered it, the agent
 * answered it on purpose, or the inbox is gone or left. The state keeps its inbox in $inboxId and its end in $isDone.
 */
trait EndsWhenAnswered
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
     * Ends the state once a reply of the agent's turn covered the owed message.
     *
     * @param  TurnReplyWritten  $event
     * @return list<never>
     */
    public function onTurnReplyWritten(TurnReplyWritten $event): array
    {
        if ($this->isCovered($event)) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Whether it is covered.
     */
    private function isCovered(TurnReplyWritten $event): bool
    {
        return $event->origin->actorId === $this->actorId
            && $event->inboxId === $this->inboxId
            && in_array($this->owedMessageId(), $event->coveredIds, true);
    }

    /**
     * Ends the state once the agent answered the owed message on purpose.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    public function onMessageCreated(MessageCreated $event): array
    {
        $answersMessage = $event->deliberateTargetId->filter($this->isOwedMessage(...))->isDefined();

        if ($event->writerId === $this->actorId && $answersMessage) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Notes that the agent took the owed message.
     *
     * @param  MessageRead  $event
     * @return list<never>
     */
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
