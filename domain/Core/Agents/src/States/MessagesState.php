<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Engine\States\StateBuilder;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxesApi;
use Generator;

/**
 * Takes in each message written in an agent's inboxes: a message for the turn it runs goes to that turn, and a message
 * a user wrote becomes an answer the agent owes, with its reply queued.
 */
#[State(Actor::class, 'agents.messages')]
final class MessagesState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly DriverRunStore $runs,
        private readonly InboxesApi $inboxes,
        private readonly ReplyTriggerResolver $triggers,
    ) {}

    // ----------[ Events ]----------

    /**
     * Pushes the messages of the running turn and the answer owed for a message a user wrote, and queues that reply.
     *
     * @param  MessageCreated  $event
     * @return Generator<mixed, ActorState|ReplyToMessage>
     */
    public function onMessageCreated(MessageCreated $event): Generator
    {
        if ($event->writerId === $this->actorId) {
            return;
        }

        if ($this->worksIn($event->inboxId)) {
            $values = [
                'inboxId' => $event->inboxId,
                'numbers' => [
                    $event->messageId => $event->number,
                ],
            ];

            yield $this->states->build(TurnMessagesState::class, $values, $this->actorId);
        }

        if ($this->isAskedToReply($event)) {
            $values = [
                'inboxId' => $event->inboxId,
                'messageId' => $event->messageId,
                'number' => $event->number,
            ];

            yield $this->states->build(ReplyToMessageState::class, $values, $this->actorId);
            yield new ReplyToMessage($this->actorId, $event->inboxId, $event->messageId);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the agent answers the message: a user wrote it in an inbox the agent is a member of, or the agent's parent
     * wrote it in the inbox of the agent's assignment.
     */
    private function isAskedToReply(MessageCreated $event): bool
    {
        $memberIds = $this->inboxes->memberIdsOf($event->inboxId);

        $isMember = in_array($this->actorId, $memberIds, true);

        return $isMember && $this->triggers->isTriggeredBy($event->writerId, $event->inboxId, $this->actorId);
    }

    /**
     * Whether the agent runs a turn about the inbox now.
     */
    private function worksIn(string $inboxId): bool
    {
        $subject = InboxSubject::of($inboxId);
        $run = $this->runs->openRunOfActor($this->actorId);

        return $run->filter(static fn (DriverRun $open): bool => $open->subject === $subject)->isDefined();
    }
}
