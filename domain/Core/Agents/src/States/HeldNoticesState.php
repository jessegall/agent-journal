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
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Data\HeldNoticeData;
use Domain\Core\Agents\Events\AgentNoticesShown;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Models\Message;
use Generator;
use Override;

/**
 * Keeps the notices held for an agent until its next turn or tool, and signals its driver once for them. One of a chat
 * with someone of another journal waits for a turn of its own, so those words never stand in a turn about other work.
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

    public function __construct(
        private readonly DriverRunStore $runs,
        private readonly DriverWorkSignals $signals,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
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
        return $this->heldNotices === [];
    }

    /**
     * Whether the notice of the source still waits.
     */
    public function holds(string $source): bool
    {
        return array_key_exists($source, $this->heldNotices);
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
        foreach ($this->sharedNotices() as $source => $notice) {
            yield ToolRuleData::text(self::keyOf($source, $notice), $notice->text);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function releaseTexts(array $keys): iterable
    {
        $isGiven = static fn (HeldNoticeData $notice, string $source): bool => in_array(
            self::keyOf($source, $notice),
            $keys,
            true,
        );

        return $this->release(array_filter($this->notices(), $isGiven, ARRAY_FILTER_USE_BOTH));
    }

    // ----------[ Lifecycle ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onEnter(): iterable
    {
        $this->signals->changedForActor($this->actorId);

        return [];
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the agent its held notices with the prompt it is sent; those that need a turn of their own come with a
     * prompt of the journal itself, once nothing else waits.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ForgetRunSubjectsCommand|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        if ($call->promptText() === JournalPrompt::of(__('agents.prompts.message_waiting'))) {
            foreach ($this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->open()) as $run) {
                yield new ForgetRunSubjectsCommand($run->id);
            }
        }

        $notices = $this->sharedNotices();

        if ($notices === [] && JournalPrompt::isGiven((string) $call->promptText())) {
            $notices = $this->notices();
        }

        yield from $this->linesOf($notices, $call->room);
    }

    /**
     * Starts the driver for the held notices, and again when it did not respond for a while, as the notices stay held
     * until it does. An agent that was stopped starts only for a message.
     *
     * @param  HookCall  $call
     * @return list<ContextLine>
     */
    #[Hook(HookType::WakeRequested)]
    public function onWakeRequested(HookCall $call): array
    {
        if ($this->isWakeAwaited()) {
            return [];
        }

        $isAboutMessage = array_any(array_keys($this->heldNotices), self::isAboutMessage(...));

        if (! $isAboutMessage && $this->isStopped()) {
            return [];
        }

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

    // ----------[ Internals ]----------

    /**
     * The held notices by their source.
     *
     * @return array<string, HeldNoticeData>
     */
    private function notices(): array
    {
        return array_map(HeldNoticeData::from(...), $this->heldNotices);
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
     * Whether the notice may stand in a turn for anything else.
     */
    private static function isShared(HeldNoticeData $notice): bool
    {
        return ! $notice->needsOwnTurn;
    }

    /**
     * The notices that fit as lines, let go once the agent is shown them: a refused tool shows only its refusal. The
     * others stay held.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @param  HookRoom  $room
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    private function linesOf(array $notices, HookRoom $room): Generator
    {
        $texts = array_map(static fn (HeldNoticeData $notice): string => $notice->text, $notices);
        $fitting = $room->fitting($texts);

        if ($fitting === []) {
            return;
        }

        foreach ($fitting as $text) {
            yield new ContextLine($text);
        }

        yield new OnDelivery(fn (): Generator => $this->release(array_intersect_key($notices, $fitting)));
    }

    /**
     * Lets go of the notices, with the read of each message one was about. The driver is signalled anew for what is left.
     *
     * @param  array<string, HeldNoticeData>  $notices
     * @return Generator<mixed, AgentNoticesShown|ReadShownMessagesCommand>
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
    }

    /**
     * Lets go of the notice of a message that was read or deleted.
     */
    private function forgetMessage(string $messageId): void
    {
        $this->forget(RecordReference::to(Message::class, $messageId)->toText());
    }

    /**
     * Whether the source of a notice names a message.
     */
    private static function isAboutMessage(string $source): bool
    {
        return RecordReference::fromText($source)->isOf(Message::class);
    }

    /**
     * Whether someone stopped the agent's last turn, which holds until its next message.
     */
    private function isStopped(): bool
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($this->actorId))
            ->filter(static fn (DriverRunContract $run): bool => $run->isStopRequested)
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
}
