<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Commands\ApplyAgentRestart\ApplyAgentRestartCommand;
use App\Agents\Commands\FailAgentRestart\FailAgentRestartCommand;
use App\Agents\Commands\KillAgentRun\KillAgentRunCommand;
use App\Agents\Dtos\AgentText;
use App\Agents\Enums\RestartFailure;
use App\Agents\Events\AgentRestartApplied;
use App\Agents\Events\AgentRestartFailed;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\SkillLoaded;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Inputs\ToolRequested;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Events\AgentSessionEnded;
use App\Deprecated\Sessions\Events\SessionTurnRecorded;
use App\Deprecated\States\Attributes\StateTickGuard;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Behaviors\PreventsToolUse;
use App\Deprecated\States\Contracts\AcknowledgesContextLine;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Engine\Contracts\Work\TickableState;
use App\Deprecated\States\Engine\Support\Ticks\TickCommandList;
use App\Deprecated\States\Engine\Ticks\TickContext;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\RestartStart;
use App\Deprecated\States\Support\WorkOccurrenceGuard;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Carbon\CarbonImmutable;
use Generator;
use App\Deprecated\States\AgentState;

/**
 * A running agent's settings changed: it asks the agent to finish its step and end its turn, lets five more tool calls
 * run and refuses the rest, ends the turn's run once thirty seconds passed, and asks the restart to be applied as soon
 * as the turn ended. It finishes once the restart is applied or failed.
 *
 * @deprecated
 */
#[StateType(self::TYPE, schemaVersion: 1)]
#[StateTickGuard(WorkOccurrenceGuard::class)]
final class RestartState extends AgentState implements AcknowledgesContextLine, FinishingState, SubjectState, TickableState, UniqueState
{
    public const string TYPE = 'core.agents.restart';

    /**
     * The tool calls that may still run after the agent was asked to stop.
     */
    public const int GRACE_CALL_LIMIT = 5;

    /**
     * The seconds after which an unanswered kill or apply is asked again.
     */
    public const int RETRY_SECOND_LIMIT = 10;

    private const string RECEIPT_KEY = 'core.restart.asked';

    /**
     * The calls that ran since the ask, by their hook id and input.
     *
     * @var list<string>
     */
    private array $ranCalls = [];

    /**
     * The calls let through, by their hook id and input, so a call delivered again is judged alike.
     *
     * @var list<string>
     */
    private array $passedCalls = [];

    private bool $isNotified = false;

    private CarbonImmutable|null $killRequestedAt = null;

    private CarbonImmutable|null $applyRequestedAt = null;

    private bool $isLeft = false;

    private readonly string $agentId;

    private readonly string $sessionId;

    private readonly string $restartId;

    private readonly string $turnId;

    private readonly CarbonImmutable $killDueAt;

    public function __construct(RestartStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->restartId = $start->restartId;
        $this->turnId = $start->turnId;
        $this->killDueAt = $start->killDueAt;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->restartId, 0);
    }

    public function isFinished(): bool
    {
        return $this->isLeft;
    }

    public function acknowledgeContextLine(string $receiptKey): void
    {
        if ($receiptKey === self::RECEIPT_KEY) {
            $this->isNotified = true;
        }
    }

    public function behaviours(): array
    {
        return [new PreventsToolUse(
            $this->toolsRemaining(...),
            static fn () => AgentText::of('core.restart.refused'),
            $this->hasPassed(...),
        )];
    }

    // ----------[ Hooks ]----------

    /**
     * Asks the apply again while it goes unanswered, and otherwise ends the turn's run once it is due, again every ten
     * seconds while the turn has not ended.
     */
    public function onTick(TickContext $tick): TickCommandList
    {
        if ($this->applyRequestedAt !== null) {
            return $this->applyAgainWhenDue($this->applyRequestedAt, $tick->now);
        }

        if (! $this->isKillDue($tick->now)) {
            return TickCommandList::none();
        }

        $this->killRequestedAt = $tick->now;

        return TickCommandList::of(new KillAgentRunCommand($this->agentId, $this->restartId));
    }

    public function onToolFinished(ToolFinished $input): ContextLine|StateReplyDecision
    {
        $this->countRan($input->identity());

        return $this->requestToStop();
    }

    public function onSkillLoaded(SkillLoaded $input): ContextLine|StateReplyDecision
    {
        return $this->requestToStop();
    }

    public function onPromptSubmitted(PromptSubmitted $input): ContextLine|StateReplyDecision
    {
        return $this->requestToStop();
    }

    public function onContextCompacted(ContextCompacted $input): ContextLine|StateReplyDecision
    {
        $this->isNotified = false;

        return $this->requestToStop();
    }

    // ----------[ Events ]----------

    /**
     * The turn it waits on ended, cleanly or killed: the restart is applied now.
     *
     * @return Generator<int, ApplyAgentRestartCommand>
     */
    public function onSessionTurnRecorded(SessionTurnRecorded $event): Generator
    {
        if (! $this->shouldApplyAfterTurn($event->turnId, $event->status)) {
            return;
        }

        $this->applyRequestedAt = CarbonImmutable::now();

        yield new ApplyAgentRestartCommand($this->agentId, $this->restartId);
    }

    public function onAgentRestartApplied(AgentRestartApplied $event): void
    {
        $this->leaveFor($event->restartId);
    }

    public function onAgentRestartFailed(AgentRestartFailed $event): void
    {
        $this->leaveFor($event->restartId);
    }

    /**
     * The session ended before the restart was applied, so there is nothing left to restart.
     *
     * @return Generator<int, FailAgentRestartCommand>
     */
    public function onAgentSessionEnded(AgentSessionEnded $event): Generator
    {
        if (! $this->shouldFailAfterSession($event->sessionId)) {
            return;
        }

        yield new FailAgentRestartCommand($this->agentId, $this->restartId, RestartFailure::SessionEnded->sentence());
    }

    // ----------[ Internals ]----------

    private function shouldApplyAfterTurn(string $turnId, SessionTurnStatus $status): bool
    {
        return $turnId === $this->turnId && ! $status->isLive() && $this->applyRequestedAt === null;
    }

    private function shouldFailAfterSession(string $sessionId): bool
    {
        return $sessionId === $this->sessionId && $this->applyRequestedAt === null;
    }

    private function toolsRemaining(): int
    {
        return self::GRACE_CALL_LIMIT - count($this->ranCalls);
    }

    private function hasPassed(FileEditRequested|ShellCommandRequested|ToolRequested $input): bool
    {
        $call = self::callOf($input->identity());

        if ($this->hasPassedCall($call)) {
            return true;
        }

        if ($this->hasRemainingTools()) {
            $this->passedCalls[] = $call;
        }

        return false;
    }

    private function countRan(HookIdentity $hook): void
    {
        $call = self::callOf($hook);

        if (! $this->hasRunCall($call)) {
            $this->ranCalls[] = $call;
        }
    }

    /**
     * One call, the same each time its hook is delivered again.
     */
    private static function callOf(HookIdentity $hook): string
    {
        return "{$hook->hookId}:{$hook->inputDigest}";
    }

    /**
     * The ask to stop, as a line the next reply carries, until a reply held it.
     */
    private function requestToStop(): ContextLine|StateReplyDecision
    {
        if ($this->isNotified()) {
            return StateReplyDecision::delegate();
        }

        return new ContextLine(AgentText::of('core.restart.asked'), self::RECEIPT_KEY);
    }

    private function isKillDue(CarbonImmutable $now): bool
    {
        $killAt = $this->killRequestedAt?->addSeconds(self::RETRY_SECOND_LIMIT) ?? $this->killDueAt;

        return $killAt->lessThanOrEqualTo($now);
    }

    private function applyAgainWhenDue(CarbonImmutable $requestedAt, CarbonImmutable $now): TickCommandList
    {
        if (! $this->isDue($requestedAt, $now)) {
            return TickCommandList::none();
        }

        return $this->requestApply($now);
    }

    private function requestApply(CarbonImmutable $now): TickCommandList
    {
        $this->applyRequestedAt = $now;

        return TickCommandList::of(new ApplyAgentRestartCommand($this->agentId, $this->restartId));
    }

    private function isDue(CarbonImmutable $requestedAt, CarbonImmutable $now): bool
    {
        return $requestedAt->addSeconds(self::RETRY_SECOND_LIMIT)->lessThanOrEqualTo($now);
    }

    private function leaveFor(string $restartId): void
    {
        if ($this->matchesRestart($restartId)) {
            $this->isLeft = true;
        }
    }

    private function hasPassedCall(string $call): bool
    {
        return in_array($call, $this->passedCalls, true);
    }

    private function hasRunCall(string $call): bool
    {
        return in_array($call, $this->ranCalls, true);
    }

    private function hasRemainingTools(): bool
    {
        return $this->toolsRemaining() > 0;
    }

    private function isNotified(): bool
    {
        return (bool) ($this->isNotified);
    }

    private function matchesRestart(string $restartId): bool
    {
        return $restartId === $this->restartId;
    }
}
