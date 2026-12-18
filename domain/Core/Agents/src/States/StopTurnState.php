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
use Domain\Core\Agents\Scripting\AgentRecipient;
use Override;

/**
 * Stops a turn at the agent's next tool, once, when the user requested it; a new turn or the end of the run lets it go.
 */
#[State(AgentRecipient::class, 'agents.stop_turn', uniqueBy: new Some(['runId']))]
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
     * Lets go of the stop when a new turn starts, which the stop was not meant for.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        $this->isDone = true;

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
        $this->isDone = true;

        return [];
    }

    /**
     * Interrupts the turn of a program in a terminal at the waiter's next question, as a user pressing Escape would.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::WakeRequested)]
    public function onWakeRequested(HookCall $call): array
    {
        return $this->stop();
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
        return $this->stop();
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
        return $this->stop();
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
     * The stop, given once.
     *
     * @return list<StateResponse>
     */
    private function stop(): array
    {
        if ($this->isDone) {
            return [];
        }

        $this->isDone = true;

        return [
            StateResponse::stop(__('agents.states.stop_turn.stopped')),
        ];
    }
}
