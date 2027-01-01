<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Events\BriefCompleted;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Agents\States\Concerns\EndsWhenReplied;
use Domain\Core\Agents\States\Concerns\RefusesStopForRequiredGoal;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Agents\States\Contracts\RequiredGoal;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\MessageFilters;
use Generator;
use Override;

/**
 * The answer an agent owes to one message, until it answers or reacts, or the message or its place in the inbox is gone.
 * The state that extends this one decides what waits for the answer.
 */
abstract class OwedReplyState extends ActorState implements ReplyOwingState, RequiredGoal
{
    use EndsWhenReplied {
        onMessageRead as private __onMessageRead;
    }
    use RefusesStopForRequiredGoal;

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
     * Whether a later message came in the same inbox: an answer to that one covers this one too, so the agent is
     * reminded of only that one.
     */
    public bool $isFollowed = false;

    /**
     * Whether an answer to a later message covered this one, of which the agent still gets a notice: a driver can lose the
     * words of a message, and the agent then never knew of it.
     */
    public bool $isCovered = false;

    /**
     * Whether it is certain that the agent saw the message: it came with a prompt, the agent used a tool of the journal
     * that names it, or its driver wrote down that it was given. One given beside a tool can be lost by the driver.
     */
    public bool $isSeen = false;

    /**
     * Whether the agent got a prompt and finished no tool since, so a message it takes now came with that prompt.
     */
    public bool $isAtPrompt = false;

    public function __construct(
        protected readonly InboxesApi $inboxes,
        protected readonly ReplyTriggerResolver $triggers,
        protected readonly WalkedAgentReader $walked,
        private readonly ActorResolver $actors,
        protected readonly RequiredGoals $required,
        protected readonly RequiredGoalWriter $writer,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Lifecycle ]----------

    /**
     * Sees whether the agent took the message before this debt was noted, as that is reported only once.
     *
     * @return list<never>
     */
    #[Override]
    public function onEnter(): array
    {
        $this->isTaken = $this->hasTakenMessage();

        return [];
    }

    // ----------[ Hooks ]----------

    /**
     * Sees whether the prompt gives the agent this message.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->isAtPrompt = true;
        $this->isSeen = $this->isSeen || $this->isGivenBy($call);

        return [];
    }

    /**
     * Names a message that an answer to a later one covered once, so an agent that never saw it still answers it; about
     * any other the state says what it has to say itself.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        $this->isAtPrompt = false;
        $this->isSeen = $this->isSeen || $this->isShownBy($call);

        if (! $this->isCovered) {
            yield from $this->remindAfterTool();

            return;
        }

        $this->isDone = true;

        if ($this->isSeen) {
            return;
        }

        yield new ContextLine(__('agents.prompts.reply_covered', [
            'number' => $this->number,
            'message' => $this->messageId,
        ]));
    }

    // ----------[ Events ]----------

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
     * Ends the debt with the agent's answer, and leaves the telling to a later message of a user in the same inbox.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageCreated(MessageCreated $event): array
    {
        if (! $this->isFollowed && $this->isFollowedBy($event)) {
            $this->isFollowed = true;
        }

        $this->endWhenAnswered($event);

        if ($this->isDone && ! $event->repliesToMessageId->filter($this->isOwedMessage(...))->isDefined()) {
            $this->cover();
        }

        return [];
    }

    /**
     * Notes that the agent took the message, and that it surely saw one that came with its prompt.
     *
     * @param  MessageRead  $event
     * @return list<never>
     */
    #[ForActor('readerId')]
    public function onMessageRead(MessageRead $event): array
    {
        $this->__onMessageRead($event);

        $this->isSeen = $this->isSeen || ($this->isAtPrompt && $this->owesAs($event->readerId, $event->messageId));

        return [];
    }

    /**
     * Ends the debt once the agent reacted to the message, or to a later one after it took this one.
     *
     * @param  MessageReactionAdded  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMessageReactionAdded(MessageReactionAdded $event): array
    {
        if (! $this->isReactionHere($event) || ! $this->isAnsweredWith($event->messageId)) {
            return [];
        }

        if ($this->isOwedMessage($event->messageId)) {
            $this->isDone = true;
        } else {
            $this->cover();
        }

        return [];
    }

    /**
     * Ends the debt once the message was deleted.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageDeleted(MessageDeleted $event): array
    {
        if ($event->messageId === $this->messageId) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Ends the debt of a message whose turn was stopped. The agent takes it as read, so no other start picks it up.
     *
     * @param  DriverRunStopRequested  $event
     * @return Generator<mixed, ReadShownMessagesCommand>
     */
    #[ForActor('actorId')]
    public function onDriverRunStopRequested(DriverRunStopRequested $event): Generator
    {
        if ($event->actorId !== $this->actorId || ! $this->isStoppedWith($event)) {
            return;
        }

        $this->isDone = true;

        foreach ($this->inboxes->findMessageById($this->messageId) as $message) {
            yield new ReadShownMessagesCommand([$this->inboxId], [$message->id => $message->version]);
        }
    }

    /**
     * Ends the debt of a brief a record answered.
     *
     * @param  BriefCompleted  $event
     * @return list<never>
     */
    #[ForActor('childActorId')]
    public function onBriefCompleted(BriefCompleted $event): array
    {
        if ($event->childActorId === $this->actorId && $event->messageId === $this->messageId) {
            $this->isDone = true;
        }

        return [];
    }

    // ----------[ Internals ]----------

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
     * Whether an answer given now ends what the agent owes: each one does.
     */
    private function endsWithAnswer(): bool
    {
        return true;
    }

    /**
     * What the agent is told after a tool while it owes the answer; nothing unless the state says so.
     *
     * @return iterable<ContextLine>
     */
    protected function remindAfterTool(): iterable
    {
        return [];
    }

    /**
     * Whether the stopped turn was about this message: one in its inbox that the agent took, or that the turn of a driver
     * without a terminal began with. One written during that turn starts the next.
     */
    private function isStoppedWith(DriverRunStopRequested $event): bool
    {
        if ($event->subject !== InboxSubject::of($this->inboxId)) {
            return false;
        }

        // The stopped run itself, as it may have ended before this state gets the event.
        $beganWithIt = $this->walked->runOf($event->runId)
            ->filter(static fn (DriverRunContract $stopped): bool => $stopped->type->is(DriverRunType::Turn))
            ->filter(fn (DriverRunContract $stopped): bool => $this->messageId < $stopped->id)
            ->isDefined();

        return $beganWithIt || $this->hasTakenMessage();
    }

    /**
     * Whether the prompt gives the agent this message.
     */
    protected function isGivenBy(HookCall $prompt): bool
    {
        return in_array($this->messageId, MessageTextWriter::messageIdsIn($prompt->promptWords()), true);
    }

    /**
     * Whether a user wrote the new message after this one in the same inbox.
     */
    private function isFollowedBy(MessageCreated $event): bool
    {
        return $event->inboxId === $this->inboxId
            && $event->messageId > $this->messageId
            && $this->triggers->isUser($event->writerId);
    }

    /**
     * The refusal of a stop for the message, while its duty leads.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    protected function refuseForMessage(HookCall $call): Generator
    {
        yield from $this->refuseStopFor($this->required, $this->writer, $this->inboxId, $this->messageId, $call);
    }

    /**
     * Whether the agent took the message, also when it read it before this debt was noted.
     */
    protected function hasTakenMessage(): bool
    {
        if ($this->isTaken) {
            return true;
        }

        $reader = $this->actors->actorOf($this->actorId);
        $filters = MessageFilters::inInbox($this->inboxId)->unreadBy($reader)->only($this->messageId);

        return ! $this->inboxes->messageExists($filters);
    }

    /**
     * Whether the finished tool proves that the agent saw the message.
     */
    private function isShownBy(HookCall $call): bool
    {
        return $call->isJournalToolWith($this->messageId) || $call->hasShown($this->messageId);
    }

    /**
     * Ends the debt as an answer to a later message covered this one; one the agent may never have seen stays open until
     * the agent got a notice of it.
     */
    private function cover(): void
    {
        $this->isDone = $this->isSeen;
        $this->isCovered = ! $this->isSeen;
    }

    /**
     * The message the agent owes an answer.
     */
    private function owedMessageId(): string
    {
        return $this->messageId;
    }

    /**
     * Whether the agent reacted, to a message in this inbox.
     */
    private function isReactionHere(MessageReactionAdded $event): bool
    {
        return $event->actorId === $this->actorId && $event->inboxId === $this->inboxId;
    }

    /**
     * Whether an answer on purpose to that message is the answer the agent owes: one to this message, or to a later one
     * once the agent took this one, so one answer can cover several messages.
     */
    private function isAnsweredWith(string $messageId): bool
    {
        return $this->isOwedMessage($messageId)
            || ($messageId > $this->messageId && $this->hasTakenMessage());
    }
}
