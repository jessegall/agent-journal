<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Drivers\DriverWorkSignals;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\ForgetRunSubjects\ForgetRunSubjectsCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Events\ProcessEndShown;
use App\Engine\Shell\ProcessEndKey;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HookRoom;
use App\Engine\States\OnDelivery;
use App\Engine\Triggers\Events\WordsShown;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Contracts\OutsiderReader;
use Domain\Core\Agents\Data\HeldNoticeData;
use Domain\Core\Agents\Events\AgentNoticesShown;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\MessageRoom;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Messages\ShownWordsReader;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Models\Message;
use Generator;
use Override;

/**
 * Keeps the notices held for an agent until its next turn or tool, and signals its driver once for them. One of a chat
 * with someone of another journal waits for a turn of its own, so those words never stand in a turn about other work,
 * and a prompt with what a person typed in such a chat brings no other notices.
 * A new agent gets no turn for a notice while the brief of its work is neither read nor held for it.
 */
#[State(AgentActorType::class, 'agents.held_notices', uniqueBy: new Some([]))]
final class HeldNoticesState extends ActorState implements ToolTextSource
{
    use ForgetsLeftInboxes;
    use ForgetsReadMessages;

    /**
     * How long the driver may take to respond to a signal before it is sent again.
     */
    private const int WAKE_RETRY_SECONDS = 60;

    /**
     * The held notices by their source, each as HeldNoticeData writes it.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $heldNotices = [];

    /**
     * When the driver was last signalled for the held notices; none while it was not.
     *
     * @var Option<string>
     */
    public Option $wakeSentAt;

    /**
     * The brief the agent has not read yet, which its first turn begins with.
     *
     * @var Option<string>
     */
    public Option $awaitedBriefId;

    /**
     * The inbox of that brief.
     *
     * @var Option<string>
     */
    public Option $awaitedInboxId;

    public function __construct(
        private readonly DriverRunStore $runs,
        private readonly DriverWorkSignals $signals,
        private readonly ShownWordsReader $shownWords,
        private readonly InboxesApi $inboxes,
        private readonly OutsideHoldReader $holdReader,
        private readonly OutsiderReader $outsiders,
        private readonly ReplyTriggerResolver $triggers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if (! $incoming instanceof self) {
            return;
        }

        if ($incoming->awaitedBriefId->isDefined()) {
            $this->awaitedBriefId = $incoming->awaitedBriefId;
            $this->awaitedInboxId = $incoming->awaitedInboxId;
        }

        if ($incoming->heldNotices !== []) {
            $this->heldNotices = [...$this->heldNotices, ...$incoming->heldNotices];
            $this->wakeSentAt = new None();

            $this->signals->changedForActor($this->actorId);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->heldNotices === [] && $this->awaitedBriefId->isEmpty();
    }

    /**
     * Whether the notice of the source still waits.
     */
    public function holds(string $source): bool
    {
        return array_key_exists($source, $this->heldNotices);
    }

    /**
     * Whether any notice waits.
     */
    public function holdsNotices(): bool
    {
        return $this->heldNotices !== [];
    }

    /**
     * Whether the agent awaits a brief that is not held for it yet.
     */
    public function isBriefOnItsWay(): bool
    {
        return $this->awaitedBriefId->filter($this->isMissing(...))->isDefined();
    }

    /**
     * Whether a turn may start for the notice of the source now.
     */
    public function startsFor(string $source): bool
    {
        return $this->holds($source)
            && ! $this->isBriefOnItsWay()
            && array_key_exists($source, $this->deliverable($this->notices()));
    }

    /**
     * The sources of the held notices the agent is to be started for.
     *
     * @return list<string>
     */
    public function startingSources(): array
    {
        if ($this->isBriefOnItsWay()) {
            return [];
        }

        return array_keys(array_filter($this->deliverable($this->notices()), self::isStarting(...)));
    }

    /**
     * Whether a turn started now would have something to give the agent.
     */
    public function hasReasonToWake(): bool
    {
        $sources = array_keys($this->deliverable($this->notices()));

        if ($sources === [] || $this->isBriefOnItsWay()) {
            return false;
        }

        return self::isAnyAboutMessage($sources) || ! $this->isStopped();
    }

    /**
     * Who wrote the notices the agent is to be started for; empty when one of them is the journal's own.
     *
     * @return list<string>
     */
    public function startingWriterIds(): array
    {
        $starting = array_intersect_key($this->notices(), array_flip($this->startingSources()));
        $writerIds = [];

        foreach ($starting as $notice) {
            if ($notice->writerId->isEmpty()) {
                return [];
            }

            $writerIds[] = $notice->writerId->get();
        }

        return array_values(array_unique($writerIds));
    }

    /**
     * Whether the prompt of the call gets a message from outside beside it.
     */
    public function givesOutsideWords(HookCall $call): bool
    {
        return array_any($this->noticesFor($call), $this->isFromOutside(...));
    }

    /**
     * Gives the agent its held notices with its next tool.
     *
     * @param  ToolCaller  $caller
     * @return Generator<mixed, ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): Generator
    {
        if ($this->holdReader->isInOutsideTurn($this->actorId)) {
            return;
        }

        foreach ($this->deliverable($this->sharedNotices()) as $source => $notice) {
            yield ToolRuleData::text(self::keyOf($source, $notice), $notice->text);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function releaseTexts(array $keys): iterable
    {
        $given = array_filter($this->notices(), self::isAmongKeys(?, ?, $keys), ARRAY_FILTER_USE_BOTH);

        return $this->release($given);
    }

    // ----------[ Lifecycle ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onEnter(): iterable
    {
        // A state that only waits for the brief holds nothing for a terminal to collect.
        if ($this->holdsNotices()) {
            $this->signals->changedForActor($this->actorId);
        }

        return [];
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the agent its held notices with the prompt it is sent; those that need a turn of their own come with a
     * prompt of the journal itself, once nothing else waits. A prompt with what a person typed in a chat with someone
     * from outside brings none, as the answer to it is read there. A notice that stands in the prompt is not repeated.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ForgetRunSubjectsCommand|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $held = array_filter($this->notices(), self::isInPrompt(?, $call->promptWords()));
        $beside = array_diff_key($this->noticesFor($call), $held);
        $shown = $this->fittingIn($this->briefFirst($beside), $call->room);

        if ($call->promptText() === JournalPrompt::of(__('agents.prompts.message_waiting'))) {
            yield from $this->startAnew($shown);
        }

        yield from $this->linesOf($shown, $held);
    }

    /**
     * Starts the driver for the held notices, and again when it did not respond for a while, as the notices stay held
     * until it does. An agent whose work was ended by a stop starts only for a message.
     *
     * @param  HookCall  $call
     * @return list<ContextLine>
     */
    #[Hook(HookType::WakeRequested)]
    public function onWakeRequested(HookCall $call): array
    {
        if ($this->isWakeAwaited() || ! $this->hasReasonToWake()) {
            return [];
        }

        $isAboutMessage = self::isAnyAboutMessage(array_keys($this->deliverable($this->notices())));

        $this->wakeSentAt = new Some(CarbonImmutable::now()->toIso8601String());

        $prompt = $isAboutMessage ? __('agents.prompts.message_waiting') : __('agents.prompts.news_waiting');

        return [new ContextLine(JournalPrompt::of($prompt))];
    }

    // ----------[ Events ]----------

    /**
     * Lets go of the notice of a deleted message.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageDeleted(MessageDeleted $event): array
    {
        $this->forgetMessage($event->messageId);

        return [];
    }

    /**
     * Lets go of the notices that were taken back.
     *
     * @param  AgentNoticeWithdrawn  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onAgentNoticeWithdrawn(AgentNoticeWithdrawn $event): array
    {
        if ($event->actorId === $this->actorId) {
            array_map($this->forget(...), $event->sources);
        }

        return [];
    }

    /**
     * Lets go of the notice of an end the agent was shown in another way.
     *
     * @param  ProcessEndShown  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onProcessEndShown(ProcessEndShown $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->forget(ProcessEndKey::of($event->processId));
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the prompt holds a message a person typed on a page, in a chat with someone from outside.
     */
    private function isTypedInSharedChat(string $prompt): bool
    {
        return array_any(MessageTextWriter::messageIdsIn($prompt), $this->isReadOutside(...));
    }

    /**
     * Whether the message was typed on a page, in a chat with someone from outside.
     */
    private function isReadOutside(string $messageId): bool
    {
        return $this->inboxes->findMessageById($messageId)
            ->filter(fn (MessageContract $message): bool => $message->isFromPage
                && $this->outsiders->isIn($message->inboxId))
            ->isDefined();
    }

    /**
     * The held notices by their source.
     *
     * @return array<string, HeldNoticeData>
     */
    private function notices(): array
    {
        return HeldNoticeData::collect($this->heldNotices);
    }

    /**
     * The notices the prompt of the call gets; none beside a prompt that holds words from outside itself, or what a
     * person typed in a chat with someone from outside.
     *
     * @param  HookCall  $call
     * @return array<string, HeldNoticeData>
     */
    private function noticesFor(HookCall $call): array
    {
        if ($this->holdReader->isOutsidePrompt($call) || $this->isTypedInSharedChat($call->promptWords())) {
            return [];
        }

        $notices = $this->deliverable($this->sharedNotices());

        if ($notices === [] && JournalPrompt::isGiven($call->promptWords())) {
            return $this->firstGroupOf($this->deliverable($this->notices()));
        }

        return $notices;
    }

    /**
     * The notices that may be given now: all of them, or only the messages of users while words from outside keep the
     * news.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @return array<string, HeldNoticeData>
     */
    private function deliverable(array $notices): array
    {
        if (! $this->holdReader->keepsNews($this->actorId)) {
            return $notices;
        }

        return array_filter($notices, $this->isWrittenByUserOrOutsider(...));
    }

    /**
     * Forgets what else reached the turns before, when a message among these was typed by a user who may write in the
     * chat the run began in.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @return Generator<int, ForgetRunSubjectsCommand>
     */
    private function startAnew(array $notices): Generator
    {
        $sources = array_filter(array_keys($notices), self::isAboutMessage(...));
        $messageIds = array_values(array_map(self::messageIdOf(...), $sources));

        foreach ($this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->open()) as $run) {
            foreach (InboxSubject::inboxIdOf($run->subject) as $inboxId) {
                if ($this->triggers->isAnyTypedByWriterOf($messageIds, $inboxId)) {
                    yield new ForgetRunSubjectsCommand($run->id);
                }
            }
        }
    }

    /**
     * Whether a user or someone from outside wrote what the notice holds.
     */
    private function isWrittenByUserOrOutsider(HeldNoticeData $notice): bool
    {
        return $notice->writerId
            ->filter(fn (string $writerId): bool => $this->triggers->isUser($writerId)
                || $this->outsiders->isOutsider($writerId))
            ->isDefined();
    }

    /**
     * The notices of the first chat and kind of writer, so words from outside never stand beside those from here.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @return array<string, HeldNoticeData>
     */
    private function firstGroupOf(array $notices): array
    {
        $groups = array_map($this->groupOf(...), $notices);

        foreach ($groups as $first) {
            return array_intersect_key($notices, array_intersect($groups, [$first]));
        }

        return [];
    }

    /**
     * The chat of the notice, and whether it holds words from outside.
     */
    private function groupOf(HeldNoticeData $notice): string
    {
        $chat = $notice->inboxId->getOrElse('none');
        $side = $this->isFromOutside($notice) ? 'outside' : 'here';

        return "{$chat}:{$side}";
    }

    /**
     * Whether someone from outside wrote what the notice holds.
     */
    private function isFromOutside(HeldNoticeData $notice): bool
    {
        return $notice->writerId->filter($this->outsiders->isOutsider(...))->isDefined();
    }

    /**
     * The notices with the awaited brief at the front.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @return array<string, HeldNoticeData>
     */
    private function briefFirst(array $notices): array
    {
        foreach ($this->awaitedBriefId as $briefId) {
            return [...array_intersect_key($notices, [self::sourceOf($briefId) => true]), ...$notices];
        }

        return $notices;
    }

    /**
     * Whether no notice of the message is held.
     */
    private function isMissing(string $messageId): bool
    {
        return ! $this->holds(self::sourceOf($messageId));
    }

    /**
     * The id of the message a source of a notice about a message names.
     */
    private static function messageIdOf(string $source): string
    {
        return RecordReference::fromText($source)->id;
    }

    /**
     * The source of a notice about the message.
     */
    private static function sourceOf(string $messageId): string
    {
        return RecordReference::to(Message::class, $messageId)->toText();
    }

    /**
     * The name of a notice in a rule: its source, with the version of the message it was written about and the time it was
     * held, so a newer one from the same source stays held.
     */
    private static function keyOf(string $source, HeldNoticeData $notice): string
    {
        return implode('@', [$source, ...$notice->version, ...$notice->heldId]);
    }

    /**
     * The held notices that may stand in a turn about anything, by their source.
     *
     * @return array<string, HeldNoticeData>
     */
    private function sharedNotices(): array
    {
        return array_filter($this->notices(), self::isShared(...));
    }

    /**
     * Whether the agent is to be started for the notice.
     */
    private static function isStarting(HeldNoticeData $notice): bool
    {
        return $notice->startsAgent;
    }

    /**
     * Whether the notice may stand in a turn for anything else.
     */
    private static function isShared(HeldNoticeData $notice): bool
    {
        return ! $notice->needsOwnTurn;
    }

    /**
     * The first of the notices whose texts fit in what is left of the answer.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @param  HookRoom  $room
     * @return array<string, HeldNoticeData>
     */
    private function fittingIn(array $notices, HookRoom $room): array
    {
        $texts = array_map(static fn (HeldNoticeData $notice): string => $notice->text, $notices);

        return array_intersect_key($notices, $room->fitting($texts));
    }

    /**
     * Whether the prompt holds the notice itself, as that of a turn on it does; one about a message is read by its own
     * road.
     */
    private static function isInPrompt(HeldNoticeData $notice, string $prompt): bool
    {
        return $notice->version->isEmpty() && str_contains($prompt, trim($notice->text));
    }

    /**
     * The notices as lines, let go once the agent is shown them, with those its prompt holds: a refused tool shows only
     * its refusal.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @param  array<string, HeldNoticeData>  $inPrompt
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    private function linesOf(array $notices, array $inPrompt): Generator
    {
        $given = [...$notices, ...$inPrompt];

        if ($given === []) {
            return;
        }

        foreach ($notices as $notice) {
            yield new ContextLine($notice->text);
        }

        yield new OnDelivery(fn (): Generator => $this->release($given));
    }

    /**
     * Lets go of the notices, with the read of each message one was about. The driver is signalled anew for what is left.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @return Generator<mixed, AgentNoticesShown|ReadShownMessagesCommand|WordsShown>
     */
    private function release(array $notices): Generator
    {
        $inboxIds = [];
        $versions = [];

        foreach ($notices as $source => $notice) {
            array_push($inboxIds, ...$notice->inboxId);

            foreach ($notice->version as $version) {
                $versions[RecordReference::fromText($source)->id] = $version;
            }
        }

        yield new AgentNoticesShown($this->actorId, array_keys($notices));

        $this->heldNotices = array_diff_key($this->heldNotices, $notices);
        $this->wakeSentAt = new None();

        $messageIds = array_map(strval(...), array_keys($versions));
        $room = new Some(new MessageRoom());

        foreach ($this->shownWords->shownTo($this->actorId, $messageIds, $room) as $shown) {
            yield $shown;
        }

        if ($versions !== []) {
            yield new ReadShownMessagesCommand(array_values(array_unique($inboxIds)), $versions);
        }
    }

    /**
     * Lets go of the notice of the source.
     */
    private function forget(string $source): void
    {
        unset($this->heldNotices[$source]);
    }

    /**
     * Lets go of every notice of the inbox.
     */
    private function forgetInbox(string $inboxId): void
    {
        foreach ($this->notices() as $source => $notice) {
            if ($notice->isIn($inboxId)) {
                $this->forget($source);
            }
        }

        if ($this->awaitedInboxId->select($inboxId)->isDefined()) {
            $this->stopAwaitingBrief();
        }
    }

    /**
     * Lets the notices start turns again.
     */
    private function stopAwaitingBrief(): void
    {
        $this->awaitedBriefId = new None();
        $this->awaitedInboxId = new None();
    }

    /**
     * Lets go of the notice of a message that was read or deleted.
     */
    private function forgetMessage(string $messageId): void
    {
        $this->forget(self::sourceOf($messageId));

        if ($this->awaitedBriefId->select($messageId)->isDefined()) {
            $this->stopAwaitingBrief();
        }
    }

    /**
     * Whether the source of a notice names a message; news such as errors of the journal names no record at all.
     */
    private static function isAboutMessage(string $source): bool
    {
        return RecordReference::findInText($source)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Message::class))
            ->isDefined();
    }

    /**
     * Whether one of the sources names a message.
     *
     * @param  list<string>  $sources
     * @return bool
     */
    private static function isAnyAboutMessage(array $sources): bool
    {
        return array_any($sources, self::isAboutMessage(...));
    }

    /**
     * Whether someone ended the agent's work with a stop, which holds until its next message.
     */
    private function isStopped(): bool
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($this->actorId))
            ->filter(static fn (DriverRunContract $run): bool => $run->waitsForMessage())
            ->isDefined();
    }

    /**
     * Whether the driver was signalled recently enough that it may still respond.
     */
    private function isWakeAwaited(): bool
    {
        return $this->wakeSentAt->filter(self::isWakeRecent(...))->isDefined();
    }

    /**
     * Whether the driver may still respond to a signal sent at this time.
     */
    private static function isWakeRecent(string $sentAt): bool
    {
        $retryAt = CarbonImmutable::parse($sentAt)->addSeconds(self::WAKE_RETRY_SECONDS);

        return CarbonImmutable::now()->isBefore($retryAt);
    }

    /**
     * Whether the notice of the source has one of the keys.
     *
     * @param  HeldNoticeData  $notice
     * @param  string  $source
     * @param  array<array-key, mixed>  $keys
     * @return bool
     */
    private static function isAmongKeys(HeldNoticeData $notice, string $source, array $keys): bool
    {
        return in_array(self::keyOf($source, $notice), $keys, true);
    }
}
