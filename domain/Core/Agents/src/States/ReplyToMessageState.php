<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\States\Concerns\EndsWhenReplied;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Override;

/**
 * The answer an agent owes to one message, from its arrival until a reply covers it, the agent answers it on purpose or
 * reacts to it, or the message or the agent's place in its inbox is gone.
 */
#[State(Actor::class, 'agents.reply_to_message', uniqueBy: new Some(['inboxId', 'messageId']))]
final class ReplyToMessageState extends ActorState implements ReplyOwingState
{
    use EndsWhenReplied;

    /**
     * The inbox of the message.
     */
    public string $inboxId;

    /**
     * The message the agent owes an answer.
     */
    public string $messageId;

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
     * The message the agent owes an answer.
     */
    private function owedMessageId(): string
    {
        return $this->messageId;
    }
}
