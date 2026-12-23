<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunDeliveries;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Concerns\CountsToolUses;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\States\Concerns\EndsWhenReplied;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Replies\TaggedReply;
use Generator;
use Override;

/**
 * The answer an agent owes to one message, until it answers or reacts, or the message or its place in the inbox is gone.
 * One to a user's message refuses the stop of a turn that leaves it open, and the tools after a few uses when it came
 * during that turn; one to an agent's message ends with the turn in which it was taken.
 */
#[State(Actor::class, 'agents.reply_to_message', uniqueBy: new Some(['inboxId', 'messageId']))]
final class ReplyToMessageState extends ActorState implements ReplyOwingState, ToolUseCounter
{
    use CountsToolUses;
    use EndsWhenReplied {
        onMessageCreated as private endWhenAnswered;
        onMessageRead as private __onMessageRead;
    }

    /**
     * The tool uses before replying.
     */
    public const string TOOL_USES_BEFORE_REPLYING = 'agents.tool_uses_before_replying';

    /**
     * From how few tool uses left the agent is reminded of them.
     */
    private const int USES_LEFT_TOLD = 2;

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
     * Whether a user wrote the message in the chat while the agent worked, so it is not left for the end of the turn.
     */
    public bool $isUrgent = false;

    /**
     * Whether the agent was shown how to answer; after that it only sees the tool uses it has left.
     */
    public bool $isAnnounced = false;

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
     * Whether it is certain that the agent saw the message: it came with a prompt, or the agent used a tool of the journal
     * that names it. One given beside another tool can be lost by the driver.
     */
    public bool $isSeen = false;

    /**
     * Whether the agent got a prompt and finished no tool since, so a message it takes now came with that prompt.
     */
    public bool $isAtPrompt = false;

    /**
     * Whether the journal started the running turn while this answer was owed, so its closing words may answer it.
     */
    public bool $isStartedByJournal = false;

    /**
     * The messages the prompt of the running turn gave the agent, in their order.
     *
     * @var list<string>
     */
    public array $givenMessageIds = [];

    public function __construct(
        private readonly Settings $settings,
        private readonly InboxesApi $inboxes,
        private readonly ActorResolver $actors,
        private readonly DriverRunStore $runs,
        private readonly ReplyTriggerResolver $triggers,
        private readonly TaggedReply $replies,
        private readonly TurnQuestionReader $questions,
        private readonly RunDeliveries $deliveries,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        $refusal = __('agents.prompts.reply_first', [
            'number' => $this->number,
            'message' => $this->messageId,
        ]);

        return [new ToolUseCountdown($this, $this->limit(), $refusal)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->isUrgent && $this->isTaken && ! $this->isDone && ! $this->isCovered;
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
     * Keeps what started the turn, as its closing words reply to the message it was started for.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $prompt = trim((string) $call->promptText());

        $this->isStartedByJournal = Option::fromValue($prompt)->isEmpty() || JournalPrompt::isGiven($prompt);
        $this->givenMessageIds = MessageTextWriter::messageIdsIn($prompt);
        $this->isAtPrompt = true;
        $this->isSeen = $this->isSeen || in_array($this->messageId, $this->givenMessageIds, true);

        return [];
    }

    /**
     * Tells the agent once how to answer, and then only when it has two tool uses or fewer left for it. One that a later
     * answer covered is named once, so an agent that never saw it still answers it.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        $this->isAtPrompt = false;
        $this->isSeen = $this->isSeen || $call->isJournalToolWith($this->messageId);

        if ($this->isCovered) {
            $this->isDone = true;

            yield new ContextLine(__('agents.prompts.reply_covered', [
                'number' => $this->number,
                'message' => $this->messageId,
            ]));

            return;
        }

        if (! $this->isUrgent || $this->isFollowed) {
            return;
        }

        $usesLeft = max(0, $this->limit() - $this->toolUses);

        $values = [
            'number' => $this->number,
            'message' => $this->messageId,
            'limit' => $this->limit(),
            'left' => $usesLeft,
        ];

        if (! $this->isAnnounced) {
            $this->isAnnounced = true;

            yield new ContextLine(__('agents.prompts.reply_within', $values));

            return;
        }

        if ($usesLeft <= self::USES_LEFT_TOLD && $this->startsNewCount()) {
            yield new ContextLine(__('agents.prompts.reply_uses_left', $values));
        }
    }

    /**
     * Keeps the agent working while a user's message that this turn leaves open has no answer; of several only the newest.
     * The debt to an agent ends with the turn in which its message was taken.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if (! $this->isFollowed && $this->isCounting()) {
            yield $this->refusalOf('agents.prompts.reply_before_stop');
        }

        if (! $this->isFollowed && $this->isLeftOpenBy($call)) {
            yield $this->refusalOf('agents.prompts.reply_elsewhere_before_stop');
        }

        if (! $this->isCovered && ! $this->isOwedToUser()) {
            yield new OnDelivery($this->endWithTurn(...));
        }
    }

    // ----------[ Events ]----------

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
        if (
            $event->actorId === $this->actorId
            && $event->inboxId === $this->inboxId
            && $this->isAnsweredWith($event->messageId)
        ) {
            $this->isOwedMessage($event->messageId) ? $this->isDone = true : $this->cover();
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

    // ----------[ Internals ]----------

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
     * The refused stop, with the words that name the message.
     */
    private function refusalOf(string $prompt): StateResponse
    {
        return StateResponse::deny(__($prompt, [
            'number' => $this->number,
            'message' => $this->messageId,
            'inbox' => $this->inboxId,
        ]));
    }

    /**
     * Whether the turn ends in another inbox without an answer to this message of a user, which the agent took.
     */
    private function isLeftOpenBy(HookCall $call): bool
    {
        if ($this->isUrgent || $this->isCovered) {
            return false;
        }

        return $this->worksElsewhere()
            && $this->isOwedToUser()
            && $this->hasTakenMessage()
            && ! $this->isNamedInClosingWordsOf($call)
            && ! $this->isRepliedToWith($call);
    }

    /**
     * Whether the closing words of the running turn go to this message as its answer, as those of a turn in a terminal
     * do to the message that started it. A stop without words closes with those of the stop refused before it; words that
     * only close an answer the agent sent in its own chat go nowhere.
     */
    private function isRepliedToWith(HookCall $call): bool
    {
        if (! $this->isStartedByJournal) {
            return false;
        }

        return $this->runs->openRunOfActor($this->actorId)
            ->filter(static fn (DriverRun $open): bool => $open->type->is(DriverRunType::Terminal))
            ->filter($this->hasWords($call, ?))
            ->filter($this->isQuestionOf(...))
            ->isDefined();
    }

    /**
     * Whether the message is the question the run's closing words go to.
     */
    private function isQuestionOf(DriverRun $run): bool
    {
        return InboxSubject::inboxIdOf($run->subject)
            ->flatMap($this->questions->questionFor($this->actorId, ?, $this->givenMessageIds))
            ->filter(fn (MessageContract $question): bool => $question->id === $this->messageId)
            ->isDefined();
    }

    /**
     * Whether the agent closes its turn with words that are written, those of a stop refused just before included.
     */
    private function hasWords(HookCall $call, DriverRun $run): bool
    {
        return Option::fromValue(trim((string) $call->closingWords()))
            ->orElse($this->runs->wordsOfRefusedStop($run->origin()))
            ->filter(fn (): bool => ! $this->deliveries->hasJustAnswered($run->subject))
            ->filter(fn (string $words): bool => ! $this->deliveries->isClosingReply($run->origin(), $words))
            ->isDefined();
    }

    /**
     * Whether the agent's running turn is in another inbox, so its closing words are no answer in this one.
     */
    private function worksElsewhere(): bool
    {
        $subject = InboxSubject::of($this->inboxId);
        $run = $this->runs->openRunOfActor($this->actorId);

        return $run->filter(static fn (DriverRun $open): bool => $open->subject !== $subject)->isDefined();
    }

    /**
     * Whether the closing words hold a reply command for the message, which is written as its answer after the stop.
     */
    private function isNamedInClosingWordsOf(HookCall $call): bool
    {
        $replies = $this->replies->textOf((string) $call->closingWords())->replies;

        return in_array($this->messageId, array_column($replies, 'messageId'), true);
    }

    /**
     * Whether a user wrote the message.
     */
    private function isOwedToUser(): bool
    {
        if ($this->isUrgent) {
            return true;
        }

        $headers = $this->inboxes->messageHeaders(MessageFilters::inInbox($this->inboxId)->only($this->messageId));

        return $headers->contains(fn (MessageHeader $message): bool => $this->triggers->isUser($message->actorId));
    }

    /**
     * Ends the debt of a message the agent took, as its turn is over.
     *
     * @return list<never>
     */
    private function endWithTurn(): array
    {
        $this->isDone = $this->hasTakenMessage();

        return [];
    }

    /**
     * Whether the agent took the message, also when it read it before this debt was noted.
     */
    private function hasTakenMessage(): bool
    {
        if ($this->isTaken) {
            return true;
        }

        $reader = $this->actors->actorOf($this->actorId);
        $filters = MessageFilters::inInbox($this->inboxId)->unreadBy($reader)->only($this->messageId);

        return $this->inboxes->messageHeaders($filters)->isEmpty();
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
     * Whether an answer on purpose to that message is the answer the agent owes: one to this message, or to a later one
     * once the agent took this one, so one answer can cover several messages.
     */
    private function isAnsweredWith(string $messageId): bool
    {
        return $this->isOwedMessage($messageId) || ($this->isTaken && $messageId > $this->messageId);
    }

    /**
     * How many tools the agent may use before it has to answer.
     */
    private function limit(): int
    {
        return $this->settings->numberOf(self::TOOL_USES_BEFORE_REPLYING);
    }
}
