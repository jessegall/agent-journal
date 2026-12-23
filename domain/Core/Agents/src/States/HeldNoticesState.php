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
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Events\AgentNoticesShown;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Models\Message;
use Generator;
use Override;

/**
 * Keeps the notices held for an agent until its next turn or tool, and signals its driver once for them.
 */
#[State(AgentActorType::class, 'agents.held_notices', uniqueBy: new Some([]))]
final class HeldNoticesState extends ActorState
{
    use ForgetsLeftInboxes;
    use ForgetsReadMessages;

    /**
     * How long the driver may take to respond to a signal before it is sent again.
     */
    private const int WAKE_RETRY_SECONDS = 60;

    /**
     * The text of each held notice, by its source.
     *
     * @var array<string, string>
     */
    public array $heldNotices = [];

    /**
     * The inbox of each held notice about a message, by its source.
     *
     * @var array<string, string>
     */
    public array $heldInboxIds = [];

    /**
     * The version of the message each held notice about one holds, by its source.
     *
     * @var array<string, int>
     */
    public array $heldVersions = [];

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
    public function onEnter(): iterable
    {
        $this->signals->changedForActor($this->actorId);

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->heldNotices = [...$this->heldNotices, ...$incoming->heldNotices];

            $this->heldInboxIds = [...$this->heldInboxIds, ...$incoming->heldInboxIds];

            $this->heldVersions = [...$this->heldVersions, ...$incoming->heldVersions];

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

    // ----------[ Hooks ]----------

    /**
     * Gives the agent its held notices when its turn starts.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        yield from $this->noticeLines();
    }

    /**
     * Gives the agent its held notices before its next tool; a tool of a subagent without states of its own is none.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        if (! $call->isToolOfAnother()) {
            yield from $this->noticeLines();
        }
    }

    /**
     * Gives the agent its held notices with the prompt it is sent.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield from $this->noticeLines();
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
     * Lets go of a notice that was taken back.
     *
     * @param  AgentNoticeWithdrawn  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onAgentNoticeWithdrawn(AgentNoticeWithdrawn $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->forget($event->source);
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The held notices as lines, let go once the agent is shown them: a refused tool shows only its refusal.
     *
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    private function noticeLines(): Generator
    {
        foreach ($this->heldNotices as $text) {
            yield new ContextLine($text);
        }

        yield new OnDelivery($this->release(...));
    }

    /**
     * Lets go of every held notice, with the read of each message one was about.
     *
     * @return Generator<mixed, AgentNoticesShown|ReadShownMessagesCommand>
     */
    private function release(): Generator
    {
        $inboxIds = array_values(array_unique($this->heldInboxIds));
        $versions = [];

        foreach ($this->heldVersions as $source => $version) {
            $versions[RecordReference::fromText($source)->id] = $version;
        }

        yield new AgentNoticesShown($this->actorId, array_keys($this->heldNotices));

        $this->heldNotices = [];
        $this->heldInboxIds = [];
        $this->heldVersions = [];

        if ($versions !== []) {
            yield new ReadShownMessagesCommand($inboxIds, $versions);
        }
    }

    /**
     * Lets go of the notice of the source.
     */
    private function forget(string $source): void
    {
        unset($this->heldNotices[$source], $this->heldInboxIds[$source], $this->heldVersions[$source]);
    }

    /**
     * Lets go of every notice of the inbox.
     */
    private function forgetInbox(string $inboxId): void
    {
        foreach (array_keys($this->heldInboxIds, $inboxId, true) as $source) {
            $this->forget($source);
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
        return $this->runs->newestRunOf($this->actorId)
            ->filter(static fn (DriverRun $run): bool => $run->is_stop_requested)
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
