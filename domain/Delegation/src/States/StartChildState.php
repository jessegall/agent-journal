<?php

declare(strict_types=1);

namespace Domain\Delegation\States;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use Carbon\CarbonImmutable;
use Domain\Automation\AutomationDomain;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Automation\Events\AutomationDeleted;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\InboxSubject;
use Domain\Delegation\Jobs\RequestChildStart;
use Domain\Delegation\Jobs\ResumeChildStart;
use Domain\Delegation\Jobs\WakeParent;
use Generator;
use Override;

/**
 * Waits for the parent to work in the chat before it starts a child agent.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
#[State(AgentActorType::class, 'delegation.start-child', uniqueBy: new Some(['requestId']))]
final class StartChildState extends ActorState implements ToolRuleSource
{
    use HasNoToolRules;

    /**
     * How long to wait before signalling the parent again.
     */
    private const int WAKE_MINUTES = 10;

    public string $requestId;

    public string $inboxId;

    public int $version;

    public bool $hasEnded = false;

    /**
     * @var Option<string>
     */
    public Option $assignmentInboxId;

    /**
     * @var Option<string>
     */
    public Option $wokeAt;

    public function __construct(
        private readonly CurrentRun $current,
        private readonly AutomationApi $automations,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self && $incoming->version > $this->version) {
            $this->version = $incoming->version;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->hasEnded || $this->assignmentInboxId->isDefined();
    }

    // ----------[ Lifecycle ]----------

    /**
     * @return Generator<int, WakeParent>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->wakeParent();
    }

    // ----------[ Hooks ]----------

    /**
     * Starts the action only from a hook of this parent's own live turn in the automation's home.
     *
     * @param  HookCall  $call
     * @return Generator<int, ResumeChildStart>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield from $this->startChild($call);
    }

    /**
     * Takes the pending action at the parent's next tool call in the chat.
     *
     * @param  HookCall  $call
     * @return Generator<int, ResumeChildStart>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        yield from $this->startChild($call);
    }

    /**
     * Takes a pending action before a turn that needs no tools closes.
     *
     * @param  HookCall  $call
     * @return Generator<int, ResumeChildStart>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        yield from $this->startChild($call);
    }

    // ----------[ Events ]----------

    /**
     * Signals the parent again when its last notice did not lead to a live turn.
     *
     * @param  RequestChildStart  $event
     * @return Generator<int, WakeParent>
     */
    #[ForActor('actorId')]
    public function onRequestChildStart(RequestChildStart $event): Generator
    {
        if ($event->requestId !== $this->requestId || $this->isSignalledFor($event->version)) {
            return;
        }

        if ($this->automations->exists(AutomationFilters::waitingOnRun($event->requestId, $event->version))) {
            yield $this->wakeParent();
        }
    }

    /**
     * Keeps the assignment inbox and releases the request when its attempt ends.
     *
     * @param  AutomationRunEnded  $event
     * @return list<never>
     */
    #[ForActor('waitingActorIds')]
    public function onAutomationRunEnded(AutomationRunEnded $event): array
    {
        if ($event->runId === $this->requestId && $event->version === $this->version) {
            $this->assignmentInboxId = $event->receipt->map(RecordReference::fromText(...))->map(
                static fn (RecordReference $receipt): string => $receipt->id,
            );

            $this->hasEnded = true;
        }

        return [];
    }

    /**
     * Releases the request when its automation is deleted.
     *
     * @param  AutomationDeleted  $event
     * @return list<never>
     */
    #[ForActor('waitingActorIds')]
    public function onAutomationDeleted(AutomationDeleted $event): array
    {
        $home = InboxSubject::of($this->inboxId);

        $filters = AutomationFilters::waitingOnRun($this->requestId, $this->version);

        if ($event->place === $home && ! $this->automations->exists($filters)) {
            $this->hasEnded = true;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the parent needs no notice for the version: it is an older one, or it was signalled a moment ago.
     */
    private function isSignalledFor(int $version): bool
    {
        if ($version !== $this->version) {
            return $version < $this->version;
        }

        return $this->wokeAt->filter(self::wasRecent(...))->isDefined();
    }

    /**
     * Records when the chosen parent was signalled for the run still waiting.
     */
    private function wakeParent(): WakeParent
    {
        $this->wokeAt = new Some(CarbonImmutable::now()->toIso8601String());

        return new WakeParent($this->actorId, $this->inboxId);
    }

    /**
     * Whether the driver still has time to take the notice.
     */
    private static function wasRecent(string $wokeAt): bool
    {
        $oldest = CarbonImmutable::now()->subMinutes(self::WAKE_MINUTES);

        return CarbonImmutable::parse($wokeAt)->isAfter($oldest);
    }

    /**
     * Continues only in the turn named by the hook.
     *
     * @param  HookCall  $call
     * @return Generator<int, ResumeChildStart>
     */
    private function startChild(HookCall $call): Generator
    {
        $subject = InboxSubject::of($this->inboxId);

        foreach ($this->current->origin() as $origin) {
            if ($origin->subject === $subject && $call->runId->select($origin->runId)->isDefined()) {
                yield new ResumeChildStart($this->requestId, $this->version, $origin);
            }
        }
    }
}
