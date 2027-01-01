<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\JournalActor;
use App\Engine\Actors\Models\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Contracts\ReportDueEvent;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Events\AgentAssigned;
use Domain\Core\Agents\Events\RequiredGoalsChanged;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Agents\Turns\ExpectedStartReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Generator;

/**
 * Takes in each message written in an agent's inboxes: a message for the turn it runs goes to that turn, a child
 * agent's answer waits to be quoted in the subject it was started in, and a message a user, the agent's parent or
 * another agent wrote to it becomes an answer the agent owes, with its reply queued.
 */
#[State(Actor::class, 'agents.messages')]
final class MessagesState extends ActorState
{
    public function __construct(
        private readonly AgentRunnerResolver $runners,
        private readonly StateBuilder $states,
        private readonly WalkedAgentReader $walkedAgents,
        private readonly InboxesApi $inboxes,
        private readonly ReplyTriggerResolver $triggers,
        private readonly AssignmentReader $assignments,
        private readonly ActorNameReader $names,
        private readonly ActorResolver $actors,
        private readonly ExpectedStartReader $starts,
        private readonly OutsideHoldReader $holds,
    ) {}

    // ----------[ Events ]----------

    /**
     * Pushes the messages of the running turn and the answer the agent owes for the message, and queues that reply. The
     * first start the reply brings is recorded before it, so the chat shows it from its first moment.
     *
     * @param  MessageCreated  $event
     * @return Generator<mixed, ActorState|DeliverMessage|RecordAgentStartCommand|RequiredGoalsChanged>
     */
    #[ForActor('readerActorIds')]
    public function onMessageCreated(MessageCreated $event): Generator
    {
        if ($event->writerId === $this->actorId || ! in_array($this->actorId, $event->readerActorIds, true)) {
            return;
        }

        yield new RequiredGoalsChanged($this->actorId);

        $run = $this->openRunIn($event->inboxId);
        $isWorking = $run->isDefined();

        if ($isWorking && $this->triggers->isFromHere($event->writerId)) {
            yield $this->turnMessageOf($event);
        }

        $isBusy = $this->isInTurnNow();
        $reader = $this->actors->actorOf($this->actorId);
        $trigger = $this->triggers->triggerOf($event->messageId, $reader, $event->repliesToMessageId->isDefined());

        foreach ($this->assignmentWithWriterOf($event) as $assignment) {
            if (! $assignment->isGivenBy($this->actorId)) {
                yield $this->assignmentWith($event, $assignment, $isBusy);
            } elseif ($trigger->isEmpty() || ! $this->isHandedMessages()) {
                yield $this->reportsOf($event, $assignment, $isBusy);
            }
        }

        foreach ($trigger as $message) {
            // A terminal's run stays open between its turns, and a message that comes then starts the next one.
            yield $this->replyOwedFor($message, $event, $this->isDuringOwnTurn($run), $isBusy);

            if ($this->isWrittenElsewhere($event)) {
                yield $this->elsewhereMessageOf($event);
            }

            if (! $isWorking && $this->starts->isFirstStart($this->actorId, $event)) {
                yield new RecordAgentStartCommand($this->actorId, $event->inboxId, StartObservation::expected());
            }

            $reply = new ReplyToMessage($this->actorId, $event->inboxId, $event->messageId);
            $isForPerson = $this->triggers->isUser($event->writerId);

            yield new DeliverMessage($reply, new Some($isForPerson));
        }
    }

    /**
     * Ends the start that was to come once the agent has the message without it.
     *
     * @param  MessageRead  $event
     * @return Generator<mixed, RecordAgentStartCommand|RequiredGoalsChanged>
     */
    #[ForActor('readerId')]
    public function onMessageRead(MessageRead $event): Generator
    {
        if ($event->readerId !== $this->actorId) {
            return;
        }

        yield new RequiredGoalsChanged($this->actorId);

        if ($this->starts->isToCome($this->actorId, $event->inboxId)) {
            yield new RecordAgentStartCommand($this->actorId, $event->inboxId, StartObservation::finished());
        }
    }

    /**
     * Queues the reply to a message whose text changed, which does nothing once the agent read the new text.
     *
     * @param  MessageUpdated  $event
     * @return Generator<mixed, DeliverMessage>
     */
    #[ForActor('memberActorIds')]
    public function onMessageUpdated(MessageUpdated $event): Generator
    {
        if ($event->writerId !== $this->actorId && $this->owesReplyTo($event)) {
            yield new DeliverMessage(new ReplyToMessage($this->actorId, $event->inboxId, $event->messageId));
        }
    }

    /**
     * Pushes the assignment the agent was given, with its brief as the message to answer.
     *
     * @param  AgentAssigned  $event
     * @return Generator<mixed, ActorState|RequiredGoalsChanged>
     */
    #[ForActor('actorId')]
    public function onAgentAssigned(AgentAssigned $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            $values = [
                'inboxId' => $event->inboxId,
                'parentActorId' => $event->parentActorId,
                'briefId' => $event->briefId,
                'owedMessageId' => $event->briefId,
                'owedMessageNumber' => $event->briefNumber,
            ];

            yield $this->states->build(GivenWorkState::class, $values, $this->actorId);
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Holds the agent that gave the work to the report its child agent handed in, until it has read all of it.
     *
     * @param  ReportDueEvent  $event
     * @return Generator<mixed, ActorState|RequiredGoalsChanged>
     */
    #[ForActor('readerActorIds')]
    public function onReportDue(ReportDueEvent $event): Generator
    {
        if ($event->lineCount === 0 || ! in_array($this->actorId, $event->readerActorIds, true)) {
            return;
        }

        $parties = [$this->actorId, $event->writerId];

        foreach ($this->assignments->activeBetween($event->inboxId, $parties) as $assignment) {
            if (! $assignment->isGivenBy($this->actorId)) {
                continue;
            }

            yield $this->states->build(UnreadReportState::class, [
                'messageId' => $event->messageId,
                'inboxId' => $event->inboxId,
                'reportId' => $event->reportId,
                'howToRead' => $event->howToRead,
                'unread' => [1 => $event->lineCount],
                'isCounted' => $this->isInTurnNow(),
            ], $this->actorId);

            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Starts a turn on a reaction to one of the agent's messages, given by someone whose message would start one too. The
     * one of another agent does only when the message asked for an answer: a thumbs-up on a report needs none.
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

            $notice = __('agents.prompts.reacted', $values);

            yield new DeliverNotice($this->actorId, $event->inboxId, $notice, [$event->actorId]);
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
     * The message as one in another inbox than the one of the running turn.
     */
    private function elsewhereMessageOf(MessageCreated $event): ElsewhereMessagesState
    {
        return $this->states->build(ElsewhereMessagesState::class, [
            'inboxId' => $event->inboxId,
            'numbers' => [$event->messageId => $event->number],
        ], $this->actorId);
    }

    /**
     * The message as the answer of a child agent to its assignment.
     */
    private function reportsOf(MessageCreated $event, AgentAssignment $assignment, bool $isBusy): WorkReportsState
    {
        $counted = $isBusy ? [$event->messageId] : [];

        return $this->states->build(WorkReportsState::class, [
            'subject' => $assignment->subject,
            'replies' => [$event->messageId => $event->inboxId],
            'counted' => $counted,
        ], $this->actorId);
    }

    /**
     * The agent's assignment with the message as the one to answer.
     */
    private function assignmentWith(
        MessageCreated $event,
        AgentAssignment $assignment,
        bool $isBusy,
    ): GivenWorkState {
        return $this->states->build(GivenWorkState::class, [
            'inboxId' => $event->inboxId,
            'parentActorId' => $event->writerId,
            'briefId' => $assignment->message_id,
            'owedMessageId' => $event->messageId,
            'owedMessageNumber' => $event->number,
            'isCounted' => $isBusy,
        ], $this->actorId);
    }

    /**
     * The reply the agent owes for the message: during its turn when a user wrote it meanwhile, else at the end of one.
     */
    private function replyOwedFor(
        MessageHeader $message,
        MessageCreated $event,
        bool $isDuringTurn,
        bool $isBusy,
    ): OwedReplyState {
        $type = $isDuringTurn && $this->isUrgent($event) ? ReplyDuringTurnState::class : ReplyToMessageState::class;

        $values = [
            'inboxId' => $event->inboxId,
            'messageId' => $event->messageId,
            'number' => $event->number,
        ];

        if ($type === ReplyToMessageState::class) {
            $values['isCounted'] = $isBusy;
        }

        $owed = $this->states->build($type, $values, $this->actorId);

        if ($owed instanceof ReplyToMessageState) {
            $owed->noteWriter($message);
        }

        return $owed;
    }

    /**
     * The agent's own message the reaction is on, when the reaction starts a turn; none for any other.
     *
     * @param  MessageReactionAdded  $event
     * @return Option<MessageContract>
     */
    private function reactedMessageOf(MessageReactionAdded $event): Option
    {
        if (! $this->triggers->isTriggeredBy($event->actorId, $event->inboxId, $this->actorId)) {
            return new None();
        }

        $isUser = $this->triggers->isUser($event->actorId);
        $filters = MessageFilters::inInbox($event->inboxId)->only($event->messageId);

        return Option::fromValue($this->inboxes->findMessages($filters)->first())
            ->filter($this->isWrittenByAgent(...))
            ->filter(static fn (MessageContract $message): bool => $isUser || $message->requestsAnswer);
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
        return $this->inboxes->exists(InboxFilters::all()->only($inboxId)->withAnyOf([$this->actorId]));
    }

    /**
     * The assignment between the agent and the writer of the message, whichever of the two gave it; none for any other
     * message.
     *
     * @param  MessageCreated  $event
     * @return Option<AgentAssignment>
     */
    private function assignmentWithWriterOf(MessageCreated $event): Option
    {
        if (JournalActor::hasId($event->writerId)) {
            return new None();
        }

        return $this->assignments->activeBetween($event->inboxId, [$this->actorId, $event->writerId]);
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

        return $this->inboxes->messageExists($unread->only($event->messageId));
    }

    /**
     * Whether the agent runs in a place of its own, such as a terminal, to which each message that needs an answer is
     * handed over.
     */
    private function isHandedMessages(): bool
    {
        return $this->runners->claimingRunnerOf($this->actorId)->isDefined();
    }

    /**
     * Whether a user or an agent of this journal wrote the message while the agent runs a turn about another inbox. An
     * agent in a terminal is no such case, as its driver is sent what waits for it.
     */
    private function isWrittenElsewhere(MessageCreated $event): bool
    {
        $subject = InboxSubject::of($event->inboxId);
        $run = $this->walkedAgents->openRunOf($this->actorId);

        $isWorkingElsewhere = $run
            ->filter(static fn (DriverRunContract $open): bool => $open->type->is(DriverRunType::Turn))
            ->filter(static fn (DriverRunContract $open): bool => $open->subject !== $subject)
            ->isDefined();

        return $isWorkingElsewhere
            && ! JournalActor::hasId($event->writerId)
            && $this->triggers->isFromHere($event->writerId);
    }

    /**
     * The agent's open run about the inbox; none while it works about something else or not at all.
     *
     * @param  string  $inboxId
     * @return Option<DriverRunContract>
     */
    private function openRunIn(string $inboxId): Option
    {
        $subject = InboxSubject::of($inboxId);
        $run = $this->walkedAgents->openRunOf($this->actorId);

        return $run->filter(static fn (DriverRunContract $open): bool => $open->subject === $subject);
    }

    /**
     * Whether the agent is in a turn, about anything.
     */
    private function isInTurnNow(): bool
    {
        return $this->walkedAgents->openRunOf($this->actorId)->filter(self::isInTurn(...))->isDefined();
    }

    /**
     * Whether a turn of the run is going on that the message may enter: none on words from outside.
     *
     * @param  Option<DriverRunContract>  $run
     * @return bool
     */
    private function isDuringOwnTurn(Option $run = new None()): bool
    {
        return $run->filter(self::isInTurn(...))->isDefined() && ! $this->holds->isInOutsideTurn($this->actorId);
    }

    /**
     * Whether a turn of the run is going on.
     */
    private static function isInTurn(DriverRunContract $run): bool
    {
        return $run->isInTurn;
    }
}
