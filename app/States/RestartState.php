<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Commands\ApplyAgentRestart\ApplyAgentRestartCommand;
use App\Agents\Commands\FailAgentRestart\FailAgentRestartCommand;
use App\Agents\Commands\KillAgentRun\KillAgentRunCommand;
use App\Agents\Data\AgentText;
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
use App\Agents\States\Support\RestartOccurrenceGuard;
use App\Sessions\Events\AgentSessionEnded;
use App\Sessions\Events\SessionTurnRecorded;
use App\States\Attributes\StateType;
use App\States\Attributes\Ticks;
use App\States\Contracts\AcknowledgesContextLines;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Decisions\ContextLine;
use App\States\Decisions\Decision;
use App\States\Engine\Contracts\Work\TickableState;
use App\States\Engine\Support\Ticks\TickCommands;
use App\States\Engine\Ticks\TickContext;
use App\States\References\SubjectReference;
use App\States\StartPayloads\RestartStart;
use App\Support\Inputs\Dtos\HookIdentity;
use Carbon\CarbonImmutable;
use Generator;

/**
 * A running agent's settings changed: it asks the agent to finish its step and end its turn, lets five more tool calls
 * run and refuses the rest, ends the turn's run once thirty seconds passed, and asks the restart to be applied as soon
 * as the turn ended. It finishes once the restart is applied or failed.
 */
#[StateType(self::TYPE, schemaVersion: 1)]
#[Ticks(RestartOccurrenceGuard::class)]
final class RestartState extends AgentState implements AcknowledgesContextLines, FinishingState, SubjectState, TickableState, UniqueState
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

    private bool $isTold = false;

    private CarbonImmutable|null $killAskedAt = null;

    private CarbonImmutable|null $applyAskedAt = null;

    private bool $isLeft = false;

    private readonly string $sessionId;

    private readonly string $restartId;

    private readonly string $turnId;

    private readonly CarbonImmutable $killDueAt;

    public function __construct(RestartStart $start)
    {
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
            $this->isTold = true;
        }
    }

    // ----------[ Lifecycle ]----------

    /**
     * Asks the apply again while it goes unanswered, and otherwise ends the turn's run once it is due, again every ten
     * seconds while the turn has not ended.
     */
    public function onTick(TickContext $tick): TickCommands
    {
        if ($this->applyAskedAt !== null) {
            return $this->applyAgainWhenDue($this->applyAskedAt, $tick->now);
        }

        if (! $this->isKillDue($tick->now)) {
            return TickCommands::none();
        }

        $this->killAskedAt = $tick->now;

        return TickCommands::of(new KillAgentRunCommand($this->restartId));
    }

    // ----------[ Hooks ]----------

    public function onToolRequested(ToolRequested $input): Decision
    {
        return $this->gate($input->identity());
    }

    public function onShellCommandRequested(ShellCommandRequested $input): Decision
    {
        return $this->gate($input->identity());
    }

    public function onFileEditRequested(FileEditRequested $input): Decision
    {
        return $this->gate($input->identity());
    }

    public function onToolFinished(ToolFinished $input): ContextLine|Decision
    {
        $this->countRan($input->identity());

        return $this->askToStop();
    }

    public function onSkillLoaded(SkillLoaded $input): ContextLine|Decision
    {
        return $this->askToStop();
    }

    public function onPromptSubmitted(PromptSubmitted $input): ContextLine|Decision
    {
        return $this->askToStop();
    }

    public function onContextCompacted(ContextCompacted $input): ContextLine|Decision
    {
        $this->isTold = false;

        return $this->askToStop();
    }

    // ----------[ Events ]----------

    /**
     * The turn it waits on ended, cleanly or killed: the restart is applied now.
     *
     * @return Generator<int, ApplyAgentRestartCommand>
     */
    public function onSessionTurnRecorded(SessionTurnRecorded $event): Generator
    {
        if ($event->turnId !== $this->turnId || $event->status->isLive() || $this->applyAskedAt !== null) {
            return;
        }

        $this->applyAskedAt = CarbonImmutable::now();

        yield new ApplyAgentRestartCommand($this->restartId);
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
        if ($event->sessionId !== $this->sessionId || $this->applyAskedAt !== null) {
            return;
        }

        yield new FailAgentRestartCommand($this->restartId, RestartFailure::SessionEnded->sentence());
    }

    // ----------[ Internals ]----------

    /**
     * Lets a call through while fewer than the grace ran, and a call it let through before when it is delivered again.
     */
    private function gate(HookIdentity $hook): Decision
    {
        $call = self::callOf($hook);
        $isPassedBefore = in_array($call, $this->passedCalls, true);

        if (count($this->ranCalls) >= self::GRACE_CALL_LIMIT && ! $isPassedBefore) {
            return Decision::deny(AgentText::of('core.restart.refused'));
        }

        if (! $isPassedBefore) {
            $this->passedCalls[] = $call;
        }

        return Decision::delegate();
    }

    private function countRan(HookIdentity $hook): void
    {
        $call = self::callOf($hook);

        if (! in_array($call, $this->ranCalls, true)) {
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
    private function askToStop(): ContextLine|Decision
    {
        if ($this->isTold) {
            return Decision::delegate();
        }

        return new ContextLine(AgentText::of('core.restart.asked'), self::RECEIPT_KEY);
    }

    private function isKillDue(CarbonImmutable $now): bool
    {
        $killAt = $this->killAskedAt?->addSeconds(self::RETRY_SECOND_LIMIT) ?? $this->killDueAt;

        return $killAt->lessThanOrEqualTo($now);
    }

    private function applyAgainWhenDue(CarbonImmutable $askedAt, CarbonImmutable $now): TickCommands
    {
        if (! $this->isDue($askedAt, $now)) {
            return TickCommands::none();
        }

        return $this->askApply($now);
    }

    private function askApply(CarbonImmutable $now): TickCommands
    {
        $this->applyAskedAt = $now;

        return TickCommands::of(new ApplyAgentRestartCommand($this->restartId));
    }

    private function isDue(CarbonImmutable $askedAt, CarbonImmutable $now): bool
    {
        return $askedAt->addSeconds(self::RETRY_SECOND_LIMIT)->lessThanOrEqualTo($now);
    }

    private function leaveFor(string $restartId): void
    {
        if ($restartId === $this->restartId) {
            $this->isLeft = true;
        }
    }
}
