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
use Domain\Delegation\Jobs\ChildStartDeadline;
use Domain\Delegation\Jobs\ExpireChildStart;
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

    private const int WAIT_MINUTES = 30;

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

    /**
     * @var Option<string>
     */
    public Option $expiresAt;

    public function __construct(
        private readonly CurrentRun $current,
        private readonly AutomationApi $automations,
    ) {}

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
     * @return Generator<int, WakeParent|ChildStartDeadline>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->setDeadline();
        yield $this->wakeParent();
    }

    // ----------[ Hooks ]----------

    /**
     * Starts the action only from a hook of this parent's own live turn in the automation's home.
     *
     * @param  HookCall  $call
     * @return Generator<int, ResumeChildStart|ExpireChildStart>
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
     * @return Generator<int, ResumeChildStart|ExpireChildStart>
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
     * @return Generator<int, ResumeChildStart|ExpireChildStart>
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
     * @return Generator<int, WakeParent|ChildStartDeadline|ExpireChildStart>
     */
    #[ForActor('actorId')]
    public function onRequestChildStart(RequestChildStart $event): Generator
    {
        $filters = AutomationFilters::waitingOnRun($event->requestId, $event->version);

        if ($this->isOfAnother($event) || ! $this->automations->exists($filters)) {
            return;
        }

        $isNewAttempt = $event->version > $this->version;

        if ($isNewAttempt || $this->expiresAt->isEmpty()) {
            $this->version = $event->version;

            yield $this->setDeadline();
            yield $this->wakeParent();
        } elseif ($this->hasExpired()) {
            yield $this->expire();
        } elseif (! $this->isSignalledFor($event->version)) {
            yield $this->wakeParent();
        }
    }

    /**
     * Fails the waiting attempt when its own deadline arrives.
     *
     * @param  ChildStartDeadline  $event
     * @return Generator<int, ExpireChildStart>
     */
    #[ForActor('actorId')]
    public function onChildStartDeadline(ChildStartDeadline $event): Generator
    {
        if ($this->isDeadlineOfThis($event) && $this->hasExpired()) {
            yield $this->expire();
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
     * Whether the event asks for another request or an older version of this one.
     *
     * @param  RequestChildStart  $event
     * @return bool
     */
    private function isOfAnother(RequestChildStart $event): bool
    {
        return $event->requestId !== $this->requestId || $event->version < $this->version;
    }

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
     * Records the last moment the actor can take this attempt.
     */
    private function setDeadline(): ChildStartDeadline
    {
        $at = CarbonImmutable::now()->addMinutes(self::WAIT_MINUTES);

        $this->expiresAt = new Some($at->toIso8601String());

        return new ChildStartDeadline($this->actorId, $this->requestId, $this->version, $at);
    }

    /**
     * Whether the deadline is that of this attempt at this request.
     */
    private function isDeadlineOfThis(ChildStartDeadline $event): bool
    {
        return $event->requestId === $this->requestId && $event->version === $this->version;
    }

    /**
     * Whether the time to take this attempt has passed.
     */
    private function hasExpired(): bool
    {
        foreach ($this->expiresAt as $expiresAt) {
            $deadline = CarbonImmutable::parse($expiresAt);

            return $deadline->lessThanOrEqualTo(CarbonImmutable::now());
        }

        return false;
    }

    /**
     * Releases the wait and gives its failed attempt to Automation.
     */
    private function expire(): ExpireChildStart
    {
        $this->hasEnded = true;

        return new ExpireChildStart($this->requestId, $this->version);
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
     * @return Generator<int, ResumeChildStart|ExpireChildStart>
     */
    private function startChild(HookCall $call): Generator
    {
        if ($this->hasExpired()) {
            yield $this->expire();

            return;
        }

        $subject = InboxSubject::of($this->inboxId);

        foreach ($this->current->origin() as $origin) {
            if ($origin->subject === $subject && $call->runId->select($origin->runId)->isDefined()) {
                yield new ResumeChildStart($this->requestId, $this->version, $origin);
            }
        }
    }
}
