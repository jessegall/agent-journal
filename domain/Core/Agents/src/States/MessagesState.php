<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Engine\States\StateBuilder;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\Events\SubagentAssigned;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\InboxesApi;
use Generator;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Takes in each message written in an agent's inboxes: a message for the turn it runs goes to that turn, a subagent's
 * answer waits to be quoted in the subject it was started in, and a message a user or the agent's parent wrote becomes
 * an answer the agent owes, with its reply queued.
 */
#[State(Actor::class, 'agents.messages')]
final class MessagesState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly DriverRunStore $runs,
        private readonly InboxesApi $inboxes,
        private readonly ReplyTriggerResolver $triggers,
        private readonly ActorNameReader $names,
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

        foreach ($this->assignmentAnsweredBy($event) as $assignment) {
            $values = [
                'subject' => $assignment->subject,
                'answers' => [
                    $event->messageId => $event->inboxId,
                ],
            ];

            yield $this->states->build(SubagentResultState::class, $values, $this->actorId);
        }

        foreach ($this->assignmentBriefedBy($event) as $assignment) {
            $values = [
                'inboxId' => $event->inboxId,
                'parentActorId' => $event->writerId,
                'briefId' => $assignment->message_id,
                'owedMessageId' => $event->messageId,
                'owedMessageNumber' => $event->number,
            ];

            yield $this->states->build(SubagentState::class, $values, $this->actorId);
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

    /**
     * Pushes the assignment the agent was given, with its brief as the message to answer.
     *
     * @param  SubagentAssigned  $event
     * @return Generator<mixed, ActorState>
     */
    public function onSubagentAssigned(SubagentAssigned $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            $values = [
                'inboxId' => $event->inboxId,
                'parentActorId' => $event->parentActorId,
                'briefId' => $event->briefId,
                'owedMessageId' => $event->briefId,
                'owedMessageNumber' => $event->briefNumber,
            ];

            yield $this->states->build(SubagentState::class, $values, $this->actorId);
        }
    }

    /**
     * Starts a turn on a reaction to one of the agent's messages, given by someone whose message would wake the agent.
     *
     * @param  MessageReactionAdded  $event
     * @return Generator<mixed, ReplyToNotice>
     */
    public function onMessageReactionAdded(MessageReactionAdded $event): Generator
    {
        foreach ($this->reactedMessageOf($event) as $message) {
            $name = $this->names->nameOf($event->actorId);

            $values = [
                'name' => $name,
                'reaction' => $event->reaction->value,
                'number' => $message->number,
            ];

            yield new ReplyToNotice($this->actorId, $event->inboxId, __('agents.states.messages.reacted', $values));
        }
    }

    // ----------[ Internals ]----------
    /**
     * The agent's own message the reaction is on, when someone who wakes the agent gave it; none for any other.
     *
     * @param  MessageReactionAdded  $event
     * @return Option<MessageResource>
     */
    private function reactedMessageOf(MessageReactionAdded $event): Option
    {
        $isWaking = $this->triggers->isTriggeredBy($event->actorId, $event->inboxId, $this->actorId);
        $message = $this->inboxes->findMessage($event->messageId)->filter($this->wrote(...));

        return $message->filter(static fn (): bool => $isWaking);
    }

    /**
     * Whether the agent wrote the message.
     */
    private function wrote(MessageResource $message): bool
    {
        return $message->actorId === $this->actorId;
    }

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
     * The assignment the agent gave whose subagent wrote the message in its inbox; none for any other message.
     *
     * @param  MessageCreated  $event
     * @return Option<AgentAssignment>
     */
    private function assignmentAnsweredBy(MessageCreated $event): Option
    {
        return AgentAssignment::query()
            ->forInbox($event->inboxId)
            ->forParentActor($this->actorId)
            ->forChildActor($event->writerId)
            ->option();
    }

    /**
     * The agent's own assignment whose parent wrote the message in its inbox; none for any other message.
     *
     * @param  MessageCreated  $event
     * @return Option<AgentAssignment>
     */
    private function assignmentBriefedBy(MessageCreated $event): Option
    {
        return AgentAssignment::query()
            ->forInbox($event->inboxId)
            ->forChildActor($this->actorId)
            ->forParentActor($event->writerId)
            ->option();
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
