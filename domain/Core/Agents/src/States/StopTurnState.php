<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Drivers\DriverWorkSignals;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Override;

/**
 * Stops a turn at the agent's next tool, once, when the user requested it; a new turn or the end of the run lets it go.
 */
#[State(AgentActorType::class, 'agents.stop_turn', uniqueBy: new Some(['runId']))]
final class StopTurnState extends ActorState implements ToolRuleSource
{
    /**
     * The run the user wants stopped.
     */
    public string $runId;

    /**
     * Whether the stop no longer applies.
     */
    public bool $isDone = false;

    /**
     * Whether the driver was given the stop.
     */
    public bool $isGiven = false;

    /**
     * Whether the waiter beside the driver is to interrupt the turn.
     */
    public bool $isInterruptDue = true;

    public function __construct(private readonly DriverWorkSignals $signals) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    /**
     * Stops the turn before the next tool of the run the stop was meant for.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if ($this->isDone || ! $caller->matchesRun($this->runId)) {
            return [];
        }

        return [ToolRuleData::stop(__('agents.prompts.turn_stopped'))];
    }

    // ----------[ Lifecycle ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onEnter(): iterable
    {
        $this->signals->changedForRun($this->runId);

        return [];
    }

    // ----------[ Hooks ]----------

    /**
     * Lets go of the stop when a new turn starts, which the stop was not meant for; a session that goes on after a
     * compaction is still in the same turn.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        if (! $call->isAfterCompaction()) {
            $this->letGo($call);
        }

        return [];
    }

    /**
     * Ends once the agent resumes its session for a new turn.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionResumed)]
    public function onSessionResumed(HookCall $call): array
    {
        $this->letGo($call);

        return [];
    }

    /**
     * Lets go of the stop when the next prompt reaches the driver first, which starts a turn nobody stopped.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->letGo($call);

        return [];
    }

    /**
     * Interrupts the turn of a driver in a terminal at the waiter's next question, as a user pressing Escape would,
     * also while the driver works; once, unless the driver goes on after it.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::InterruptRequested)]
    public function onInterruptRequested(HookCall $call): array
    {
        if ($this->isInterruptDue) {
            return $this->stop($call);
        }

        return [];
    }

    /**
     * Keeps that the driver was given the stop, and has the waiter interrupt a turn that goes on after it.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        $this->stop($call, isInterruptDue: $this->isGiven);

        return [];
    }

    /**
     * Stops the turn after the tool ran, each time the driver goes on after a stop.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        return $this->stop($call, isInterruptDue: $this->isGiven);
    }

    // ----------[ Events ]----------

    /**
     * Lets go of the stop once its run ended.
     *
     * @param  DriverRunEnded  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onDriverRunEnded(DriverRunEnded $event): array
    {
        if ($event->runId === $this->runId) {
            $this->isDone = true;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Lets go of the stop when the call is of the run it was meant for.
     */
    private function letGo(HookCall $call): void
    {
        $this->isDone = $this->isDone || $call->mayComeFrom($this->runId);
    }

    /**
     * The stop, given only to the run it was meant for.
     *
     * @param  HookCall  $call
     * @param  bool  $isInterruptDue  whether the waiter interrupts the turn as well, as an earlier stop did not end it
     * @return list<StateResponse>
     */
    private function stop(HookCall $call, bool $isInterruptDue = false): array
    {
        if ($this->isDone || ! $call->mayComeFrom($this->runId)) {
            return [];
        }

        if ($isInterruptDue && ! $this->isInterruptDue) {
            $this->signals->changedForRun($this->runId);
        }

        $this->isGiven = true;
        $this->isInterruptDue = $isInterruptDue;

        return [StateResponse::stop(__('agents.prompts.turn_stopped'))];
    }
}
