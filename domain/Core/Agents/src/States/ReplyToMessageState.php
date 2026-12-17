<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Override;

/**
 * The answer an agent owes to one message, from its arrival until a reply covers it, the agent answers it on purpose or
 * reacts to it, or the message or the agent's place in its inbox is gone.
 */
#[State(Actor::class, 'agents.reply_to_message', besideParent: true, uniqueBy: ['inboxId', 'messageId'])]
final class ReplyToMessageState extends ActorState
{
    use ForgetsLeftInboxes;

    /**
     * The inbox of the message.
     */
    public string $inboxId = '';

    /**
     * The message the agent owes an answer.
     */
    public string $messageId = '';

    /**
     * The message's number.
     */
    public int $number = 0;

    /**
     * Whether the answer is no longer owed.
     */
    public bool $isDone = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Events ]----------

    /**
     * Ends the debt once a reply of the agent's turn covered the message.
     *
     * @param  TurnReplyWritten  $event
     * @return list<never>
     */
    public function onTurnReplyWritten(TurnReplyWritten $event): array
    {
        $isCovered = $event->origin->actorId === $this->actorId
            && $event->inboxId === $this->inboxId
            && in_array($this->messageId, $event->coveredIds, true);

        if ($isCovered) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Ends the debt once the agent answered the message on purpose.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    public function onMessageCreated(MessageCreated $event): array
    {
        $isOwnWriting = $event->writerId === $this->actorId;
        $answersMessage = $event->deliberateTargetId->filter($this->isThisMessage(...))->isDefined();

        if ($isOwnWriting && $answersMessage) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Ends the debt once the agent reacted to the message.
     *
     * @param  MessageReactionAdded  $event
     * @return list<never>
     */
    public function onMessageReactionAdded(MessageReactionAdded $event): array
    {
        if ($event->actorId === $this->actorId && $event->messageId === $this->messageId) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Ends the debt once the message was deleted.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    public function onMessageDeleted(MessageDeleted $event): array
    {
        if ($event->messageId === $this->messageId) {
            $this->isDone = true;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the id is the one of the message the agent owes an answer.
     */
    private function isThisMessage(string $messageId): bool
    {
        return $messageId === $this->messageId;
    }

    /**
     * Ends the debt when the inbox is the message's.
     */
    private function forgetInbox(string $inboxId): void
    {
        if ($inboxId === $this->inboxId) {
            $this->isDone = true;
        }
    }
}
