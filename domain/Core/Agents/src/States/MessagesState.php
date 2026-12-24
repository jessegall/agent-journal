<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Events\SubagentAssigned;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Turns\ExpectedStartReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Generator;

/**
 * Takes in each message written in an agent's inboxes: a message for the turn it runs goes to that turn, a subagent's
 * answer waits to be quoted in the subject it was started in, and a message a user, the agent's parent or another agent
 * wrote to it becomes an answer the agent owes, with its reply queued.
 */
#[State(Actor::class, 'agents.messages')]
final class MessagesState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly DriverRunStore $runs,
        private readonly InboxesApi $inboxes,
        private readonly ReplyTriggerResolver $triggers,
        private readonly AssignmentReader $assignments,
        private readonly ActorNameReader $names,
        private readonly ActorResolver $actors,
        private readonly ExpectedStartReader $starts,
    ) {}

    // ----------[ Events ]----------

    /**
     * Pushes the messages of the running turn and the answer the agent owes for the message, and queues that reply. The
     * first start the reply brings is recorded before it, so the chat shows it from its first moment.
     *
     * @param  MessageCreated  $event
     * @return Generator<mixed, ActorState|RecordAgentStartCommand|ReplyToMessage>
     */
    #[ForActor('memberActorIds')]
    public function onMessageCreated(MessageCreated $event): Generator
    {
        // Each answer below is for a member of the inbox, so one look at its members spares the rest for every other agent.
        if ($event->writerId === $this->actorId || ! $this->isMemberOf($event->inboxId)) {
            return;
        }

        $isWorking = $this->worksIn($event->inboxId);

        if ($isWorking && $this->triggers->isFromHere($event->writerId)) {
            yield $this->turnMessageOf($event);
        }

        foreach ($this->assignmentReportedBy($event) as $assignment) {
            yield $this->subagentResultOf($event, $assignment);
        }

        foreach ($this->assignmentBriefedBy($event) as $assignment) {
            yield $this->assignmentWith($event, $assignment);
        }

        if ($this->triggers->isTrigger($event->messageId, $this->actors->actorOf($this->actorId))) {
            yield $this->replyOwedFor($event, $isWorking);

            if ($this->starts->isFirstStart($this->actorId, $event->inboxId)) {
                yield new RecordAgentStartCommand($this->actorId, $event->inboxId, StartObservation::expected());
            }

            yield new ReplyToMessage($this->actorId, $event->inboxId, $event->messageId);
        }
    }

    /**
     * Ends the start that was to come once the agent has the message without it.
     *
     * @param  MessageRead  $event
     * @return Generator<mixed, RecordAgentStartCommand>
     */
    #[ForActor('readerId')]
    public function onMessageRead(MessageRead $event): Generator
    {
        if ($event->readerId === $this->actorId && $this->starts->isToCome($this->actorId, $event->inboxId)) {
            yield new RecordAgentStartCommand($this->actorId, $event->inboxId, StartObservation::finished());
        }
    }

    /**
     * Queues the reply to a message whose text changed, which does nothing once the agent read the new text.
     *
     * @param  MessageUpdated  $event
     * @return Generator<mixed, ReplyToMessage>
     */
    #[ForActor('memberActorIds')]
    public function onMessageUpdated(MessageUpdated $event): Generator
    {
        if ($event->writerId !== $this->actorId && $this->owesReplyTo($event)) {
            yield new ReplyToMessage($this->actorId, $event->inboxId, $event->messageId);
        }
    }

    /**
     * Pushes the assignment the agent was given, with its brief as the message to answer.
     *
     * @param  SubagentAssigned  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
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
     * Starts a turn on a reaction to one of the agent's messages, given by someone whose message would start one too.
     *
     * @param  MessageReactionAdded  $event
     * @return Generator<mixed, DeliverNotice>
     */
    #[ForActor('writerId')]
    public function onMessageReactionAdded(MessageReactionAdded $event): Generator
    {
        foreach ($this->reactedMessageOf($event) as $message) {
            $name = $this->names->nameOf($event->actorId);

            $values = [
                'name' => $name,
                'reaction' => $event->reaction->value,
                'message' => $message->id,
            ];

            yield new DeliverNotice($this->actorId, $event->inboxId, __('agents.prompts.reacted', $values));
        }
    }

    // ----------[ Internals ]----------

    /**
     * The message as one of the running turn.
     */
    private function turnMessageOf(MessageCreated $event): TurnMessagesState
    {
        return $this->states->build(TurnMessagesState::class, [
            'inboxId' => $event->inboxId,
            'numbers' => [$event->messageId => $event->number],
        ], $this->actorId);
    }

    /**
     * The message as the answer of a subagent to its assignment.
     */
    private function subagentResultOf(MessageCreated $event, AgentAssignment $assignment): SubagentResultState
    {
        return $this->states->build(SubagentResultState::class, [
            'subject' => $assignment->subject,
            'replies' => [$event->messageId => $event->inboxId],
        ], $this->actorId);
    }

    /**
     * The agent's assignment with the message as the one to answer.
     */
    private function assignmentWith(MessageCreated $event, AgentAssignment $assignment): SubagentState
    {
        return $this->states->build(SubagentState::class, [
            'inboxId' => $event->inboxId,
            'parentActorId' => $event->writerId,
            'briefId' => $assignment->message_id,
            'owedMessageId' => $event->messageId,
            'owedMessageNumber' => $event->number,
        ], $this->actorId);
    }

    /**
     * The reply the agent owes for the message.
     */
    private function replyOwedFor(MessageCreated $event, bool $isWorking): ReplyToMessageState
    {
        return $this->states->build(ReplyToMessageState::class, [
            'inboxId' => $event->inboxId,
            'messageId' => $event->messageId,
            'number' => $event->number,
            'isUrgent' => $isWorking && $this->isUrgent($event),
        ], $this->actorId);
    }

    /**
     * The agent's own message the reaction is on, when it was given by someone whose messages start a turn; none for
     * any other.
     *
     * @param  MessageReactionAdded  $event
     * @return Option<MessageHeader>
     */
    private function reactedMessageOf(MessageReactionAdded $event): Option
    {
        $isWaking = $this->triggers->isTriggeredBy($event->actorId, $event->inboxId, $this->actorId);
        $named = $this->inboxes->messageHeaders(MessageFilters::inInbox($event->inboxId)->only($event->messageId));
        $message = Option::fromValue($named->first())->filter($this->isWrittenByAgent(...));

        return $message->filter(static fn (): bool => $isWaking);
    }

    /**
     * Whether the agent wrote the message.
     */
    private function isWrittenByAgent(MessageHeader $message): bool
    {
        return $message->actorId === $this->actorId;
    }

    /**
     * Whether the agent answers the message: it is a member of the inbox, and the message is one that starts a reply.
     */
    private function owesReplyTo(MessageUpdated $event): bool
    {
        return $this->isMemberOf($event->inboxId)
            && $this->triggers->isTrigger($event->messageId, $this->actors->actorOf($this->actorId));
    }

    /**
     * Whether the agent is a member of the inbox.
     */
    private function isMemberOf(string $inboxId): bool
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        return Option::fromValue($inbox)
            ->flatMap(fn (InboxContract $record): Option => $record->memberAccessOf($this->actorId))
            ->isDefined();
    }

    /**
     * The assignment the agent gave whose subagent wrote the message in its inbox; none for any other message.
     *
     * @param  MessageCreated  $event
     * @return Option<AgentAssignment>
     */
    private function assignmentReportedBy(MessageCreated $event): Option
    {
        return $this->assignments->activeBetween($event->inboxId, $this->actorId, $event->writerId);
    }

    /**
     * The agent's own assignment whose parent wrote the message in its inbox; none for any other message.
     *
     * @param  MessageCreated  $event
     * @return Option<AgentAssignment>
     */
    private function assignmentBriefedBy(MessageCreated $event): Option
    {
        return $this->assignments->activeBetween($event->inboxId, $event->writerId, $this->actorId);
    }

    /**
     * Whether a message written while the agent works there comes from a user. One the agent has read already is the
     * prompt the user typed in the agent's terminal, which the end of the turn answers.
     */
    private function isUrgent(MessageCreated $event): bool
    {
        if (! $this->triggers->isUser($event->writerId)) {
            return false;
        }

        $unread = MessageFilters::inInbox($event->inboxId)->unreadBy($this->actors->actorOf($this->actorId));

        return $this->inboxes->messageHeaders($unread->only($event->messageId))->isNotEmpty();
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
