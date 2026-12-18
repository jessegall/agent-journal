<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Concerns;

use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\TurnReplyWritten;

/**
 * Ends a state that owes an answer to one message of its inbox: once a reply of the agent's turn covered it, the agent
 * answered it on purpose, or the inbox is gone or left. The state keeps its inbox in $inboxId and its end in $isDone.
 */
trait EndsWhenAnswered
{
    use ForgetsLeftInboxes;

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
