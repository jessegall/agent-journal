<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Override;

/**
 * Stops a turn at the agent's next tool, once, when the user requested it; a new turn or the end of the run lets it go.
 */
#[State(AgentActorType::class, 'agents.stop_turn', uniqueBy: new Some(['runId']))]
final class StopTurnState extends ActorState
{
    /**
     * The run the user wants stopped.
     */
    public string $runId;

    /**
     * Whether the stop was given or no longer applies.
     */
    public bool $isDone = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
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
     * also while the driver works.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::InterruptRequested)]
    public function onInterruptRequested(HookCall $call): array
    {
        return $this->stop($call);
    }

    /**
     * Stops the turn before the tool runs.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        return $this->stop($call);
    }

    /**
     * Stops the turn after the tool ran.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        return $this->stop($call);
    }

    // ----------[ Events ]----------

    /**
     * Lets go of the stop once its run ended.
     *
     * @param  DriverRunEnded  $event
     * @return list<never>
     */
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
     * The stop, given once and only to the run it was meant for.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    private function stop(HookCall $call): array
    {
        if ($this->isDone || ! $call->mayComeFrom($this->runId)) {
            return [];
        }

        $this->isDone = true;

        return [StateResponse::stop(__('agents.prompts.turn_stopped'))];
    }
}
