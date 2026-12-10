<?php

declare(strict_types=1);

namespace Domain\Plans\Support\States;

use App\Agents\Dtos\AgentText;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\UniqueState;
use App\States\Contracts\Work\WaitingState;
use App\States\Contracts\Work\WorkState;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Data\PlanInHand;
use Domain\Plans\Data\PlansInHand;
use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanProgressChanged;
use Domain\Plans\Events\PlanWorkAccepted;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;

/**
 * An agent's work on the plans it works on, one state for all of them: the plan taken last is the one in focus, and
 * ending that one moves the focus to the one before it.
 *
 * @deprecated
 */
#[StateType('plans.work', schemaVersion: 1)]
final class WorkOnPlansState extends AgentState implements DurableState, FinishingState, InstructingState, UniqueState, WaitingState, WorkState
{
    private bool $hasEnded = false;

    private PlansInHand $plans;

    public function __construct(PlanWorkStart $start)
    {
        $this->plans = PlansInHand::of(new PlanInHand($start->planId));
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Plan::linkType(), $this->plans->focused()->planId);
    }

    public function isFinished(): bool
    {
        return $this->hasEnded;
    }

    public function isWaitingOnAgent(): bool
    {
        return ! $this->hasEnded;
    }

    public function instruction(): AgentText
    {
        $focused = $this->plans->focused();

        return AgentText::of('plans.working_on', [
            'plan' => $focused->number,
            'finished' => $focused->hasFinished,
            'total' => $focused->total,
        ]);
    }

    // ----------[ Events ]----------

    public function onPlanWorkAccepted(PlanWorkAccepted $event): void
    {
        if ($this->plans->holds($event->planId)) {
            $this->plans = $this->plans->focusedOn($event->planId);

            return;
        }

        $this->plans = $this->plans->takenIn(new PlanInHand($event->planId));
    }

    public function onPlanFinished(PlanFinished $event): void
    {
        $this->letGo($event->planId);
    }

    public function onPlanCancelled(PlanCancelled $event): void
    {
        $this->letGo($event->planId);
    }

    public function onPlanProgressChanged(PlanProgressChanged $event): void
    {
        foreach ($this->plans->itemOf($event->planId) as $plan) {
            $plan->count($event);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Lets the plan go, so the plan before it is in focus; when it was the last plan, the state ends.
     */
    private function letGo(string $planId): void
    {
        if (! $this->plans->holds($planId)) {
            return;
        }

        if ($this->plans->holdsOnly($planId)) {
            $this->hasEnded = true;

            return;
        }

        $this->plans = $this->plans->without($planId);
    }
}
