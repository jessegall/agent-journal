<?php

declare(strict_types=1);

namespace Domain\JournalLinks\States;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\OpenRunReader;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\HeldToTalk;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HeldLine;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\OutsideHold;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\JournalLinks\Events\LinkReachEvent;
use Domain\JournalLinks\Events\OutsideTurnEnded;
use Domain\JournalLinks\Support\OnlyTalk;
use Domain\JournalLinks\Support\OutsideWordsLineWriter;
use Generator;
use Override;

/**
 * Holds an agent to talking about a chat with another journal: in each turn about that chat, and everywhere once words
 * from outside reached it, until it gets a newer message of a signed-in person there.
 */
#[StaleAfter(LinkReachEvent::class)]
#[State(AgentActorType::class, 'journal_links.outsider_turn', uniqueBy: new Some(['inboxId']))]
final class OutsiderTurnState extends ActorState implements HeldToTalk, OutsideHold, ToolRuleSource
{
    /**
     * How many messages of users it remembers at most.
     */
    private const int USER_MESSAGES_LIMIT = 20;

    /**
     * The inbox of the chat.
     */
    public string $inboxId;

    /**
     * The visit of a guest the hold is for, as its fields; none for a chat with another journal.
     *
     * @var Option<array<string, mixed>>
     */
    public Option $visit;

    /**
     * Whether words from outside reached the agent and no signed-in person wrote there since.
     */
    public bool $isHeld = false;

    /**
     * Whether the turn that got the newest of those words ended.
     */
    public bool $isTurnOver = false;

    /**
     * The numbers of the messages from outside the agent got.
     *
     * @var list<int>
     */
    public array $outsideNumbers = [];

    /**
     * The number of the newest message in the chat when the agent last got words from outside.
     *
     * @var Option<int>
     */
    public Option $lastNumber;

    /**
     * Who wrote those messages.
     *
     * @var list<string>
     */
    public array $writerNames = [];

    /**
     * Whether the chat was deleted.
     */
    public bool $isChatGone = false;

    /**
     * The messages users sent themselves since the agent got words from outside, the newest last.
     *
     * @var list<string>
     */
    public array $userMessageIds = [];

    public function __construct(
        private readonly OnlyTalk $onlyTalk,
        private readonly OpenRunReader $runs,
        private readonly InboxesApi $inboxes,
        private readonly UserReader $users,
        private readonly ActorOriginReader $origins,
        private readonly OutsideWordsLineWriter $lines,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if (! $incoming instanceof self || ! $incoming->isHeld) {
            return;
        }

        $this->isHeld = true;
        $this->isTurnOver = false;
        $this->userMessageIds = [];

        $numbers = array_unique([...$this->outsideNumbers, ...$incoming->outsideNumbers]);

        sort($numbers);

        $this->outsideNumbers = $numbers;
        $this->lastNumber = $this->newestOf($this->lastNumber, $incoming->lastNumber);
        $this->writerNames = array_values(array_unique([...$this->writerNames, ...$incoming->writerNames]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInOutsideTurn(): bool
    {
        return $this->isHeld && ! $this->isTurnOver;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepsNews(): bool
    {
        return $this->isInOutsideTurn() || ($this->isHeld && $this->isHeldToTalk());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isHeldToTalk(): bool
    {
        if ($this->isHeld && ! $this->isChatThere()) {
            return true;
        }

        return ($this->isHeld || $this->isTurnOfChat()) && $this->onlyTalk->holdsIn($this->inboxId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holdsWordsOf(string $recordId): bool
    {
        return $this->isHeld && $recordId === $this->inboxId;
    }

    /**
     * The line that says which messages in the chat came from outside; none while none did.
     *
     * @return Option<string>
     */
    public function warning(): Option
    {
        if ($this->outsideNumbers === []) {
            return new None();
        }

        return new Some($this->lines->lineOf($this->inboxId, $this->writerNames, $this->outsideNumbers));
    }

    /**
     * {@inheritDoc}
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $rules = $this->isHeldToTalk() ? $this->onlyTalk->rulesFor($this->inboxId) : [];

        return [...$rules, ...$this->unreadUserRules()];
    }

    // ----------[ Hooks ]----------

    /**
     * Notes that an earlier turn is over, and says again whose words are no decision of the user.
     *
     * @param  HookCall  $call
     * @return list<ContextLine|OutsideTurnEnded>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $changed = $this->endTurn();

        if ($this->isHeld) {
            return $changed;
        }

        $warned = $this->warning()->map(static fn (string $line): array => [new ContextLine($line)])->getOrElse([]);

        return [...$changed, ...$warned];
    }

    /**
     * Lets the agent end its turn at once while its news is kept, so nothing of its own work takes the place of its
     * answer.
     *
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(): Generator
    {
        if ($this->keepsNews()) {
            yield StateResponse::allow();
        }

        yield new OnDelivery($this->endTurn(...));
    }

    /**
     * Notes at a finished tool that the chat was deleted, which reaches who is no member of it too.
     *
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(): array
    {
        if ($this->isHeld && ! $this->isChatThere()) {
            $this->isChatGone = true;
        }

        return [];
    }

    // ----------[ Events ]----------

    /**
     * Notes a message a user sent themselves while the agent is held.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageCreated(MessageCreated $event): array
    {
        if ($this->isHeld && ! $event->isStandIn && $this->isUser($event->writerId)) {
            $ids = [...$this->userMessageIds, $event->messageId];

            $this->userMessageIds = array_slice($ids, -self::USER_MESSAGES_LIMIT);
        }

        return [];
    }

    /**
     * Notes that the chat was deleted, so what the agent may do is worked out again.
     *
     * @param  InboxDeleted  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onInboxDeleted(InboxDeleted $event): array
    {
        if ($event->inboxId === $this->inboxId) {
            $this->isChatGone = true;
        }

        return [];
    }

    /**
     * Notes that the turn is over, also when it was stopped or broke off.
     *
     * @param  DriverRunEnded  $event
     * @return list<OutsideTurnEnded>
     */
    #[ForActor('actorId')]
    public function onDriverRunEnded(DriverRunEnded $event): array
    {
        if ($event->actorId !== $this->actorId) {
            return [];
        }

        return $this->endTurn();
    }

    /**
     * Lets the agent go once it gets a message a user sent themselves after the words from outside, in a later turn than
     * the one that got those.
     *
     * @param  MessageRead  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('readerId')]
    public function onMessageRead(MessageRead $event): Generator
    {
        if ($event->readerId !== $this->actorId || ! $this->isHeld || ! $this->isTurnOver) {
            return;
        }

        if (! in_array($event->messageId, $this->userMessageIds, true) || ! $this->endsHold($event)) {
            return;
        }

        $this->isHeld = false;
        $this->userMessageIds = [];

        foreach ($this->warning() as $line) {
            yield new HeldLine("outsider-words:{$this->inboxId}", $line);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The higher of the two numbers.
     *
     * @param  Option<int>  $first
     * @param  Option<int>  $second
     * @return Option<int>
     */
    private function newestOf(Option $first = new None(), Option $second = new None()): Option
    {
        foreach ($second as $newer) {
            return new Some($first->filter(static fn (int $older): bool => $older > $newer)->getOrElse($newer));
        }

        return $first;
    }

    /**
     * Notes that the turn is over, after which what rested during it is owed again.
     *
     * @return list<OutsideTurnEnded>
     */
    private function endTurn(): array
    {
        $wasRunning = $this->isInOutsideTurn();

        $this->isTurnOver = true;

        if ($wasRunning) {
            return [new OutsideTurnEnded($this->actorId)];
        }

        return [];
    }

    /**
     * Whether a user's message read here ends the hold: a newer one of the chat for its member, one of the chat it works
     * in for who is no member, and any one once the chat is gone.
     */
    private function endsHold(MessageRead $event): bool
    {
        if (! $this->isChatThere()) {
            return true;
        }

        if ($this->isMember()) {
            return $event->inboxId === $this->inboxId && $this->isNewerThanOutsideWords($event->messageId);
        }

        return $this->turnInboxId()->select($event->inboxId)->isDefined();
    }

    /**
     * Whether the message of the chat was written after the newest one the agent got words from outside with.
     */
    private function isNewerThanOutsideWords(string $messageId): bool
    {
        $filters = MessageFilters::inInbox($this->inboxId)->only($messageId);

        return $this->inboxes->findMessages($filters, new MessageHeaders())->contains(
            fn (MessageHeader $message): bool => $this->lastNumber->filter(
                static fn (int $last): bool => $message->number > $last,
            )->isDefined(),
        );
    }

    /**
     * Whether the actor is a user of this journal.
     */
    private function isUser(string $actorId): bool
    {
        return $this->origins->originsOf([$actorId]) === [] && $this->users->among([$actorId]) !== [];
    }

    /**
     * Whether the chat still stands.
     */
    private function isChatThere(): bool
    {
        return ! $this->isChatGone && $this->inboxes->exists(InboxFilters::all()->only($this->inboxId));
    }

    /**
     * Whether the agent is a member of the chat.
     */
    private function isMember(): bool
    {
        return $this->inboxes->exists(InboxFilters::all()->only($this->inboxId)->withAnyOf([$this->actorId]));
    }

    /**
     * The rules that keep a user's unread message of the chat closed in a turn on words from outside.
     *
     * @return list<ToolRuleData>
     */
    private function unreadUserRules(): array
    {
        if (! $this->isInOutsideTurn()) {
            return [];
        }

        $reader = $this->actors->actorOf($this->actorId);
        $filters = MessageFilters::inInbox($this->inboxId)->unreadBy($reader);

        $ids = $this->inboxes->findMessages($filters, new MessageHeaders())
            ->filter(fn (MessageHeader $message): bool => $this->isUser($message->actorId))
            ->keys()
            ->values()
            ->all();

        if ($ids === []) {
            return [];
        }

        $reason = __('journal-links.prompts.waits_for_its_turn', ['inbox' => $this->inboxId]);

        return [
            ToolRuleData::deny(ToolConditionData::ofJournalTools(['messages_read'])->onlyGiven($ids), $reason),
            ToolRuleData::deny(ToolConditionData::ofJournalTools(['messages_index']), $reason),
        ];
    }

    /**
     * Whether the agent's running turn is about the chat.
     */
    private function isTurnOfChat(): bool
    {
        return $this->turnInboxId()->select($this->inboxId)->isDefined();
    }

    /**
     * The chat the agent's running turn is about; none for other work.
     *
     * @return Option<string>
     */
    private function turnInboxId(): Option
    {
        return $this->runs->openRunOf($this->actorId)
            ->flatMap(static fn (DriverRunContract $run): Option => InboxSubject::inboxIdOf($run->subject));
    }
}
