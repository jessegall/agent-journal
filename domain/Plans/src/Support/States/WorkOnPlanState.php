<?php

declare(strict_types=1);

namespace Domain\Plans\Support\States;

use App\Agents\Data\AgentText;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Contracts\Work\WorkState;
use App\States\References\SubjectReference;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanProgressChanged;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent working on a started plan. The plan stays open until the state receives it finished or cancelled; it keeps
 * the newest counts it received for the plan and shows them in its instruction.
 */
#[StateType('plans.work', schemaVersion: 1)]
final class WorkOnPlanState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, WaitingState, WorkState
{
    private bool $isOpen = true;

    private int $number = 0;

    private int $hasFinished = 0;

    private int $total = 0;

    private int $countedAtMicroseconds = 0;

    private readonly string $planId;

    public function __construct(PlanWorkStart $start)
    {
        $this->planId = $start->planId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->planId, 1);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Plan::linkType(), $this->planId);
    }

    public function isFinished(): bool
    {
        return ! $this->isOpen;
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->isOpen;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        $agentText = AgentText::of('plans.working_on', [
            'plan' => $this->number,
            'finished' => $this->hasFinished,
            'total' => $this->total,
        ]);

        return new Some($agentText);
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof PlanEvent || $event->planId === $this->planId;
    }

    // ----------[ Events ]----------

    public function onPlanFinished(PlanFinished $event): void
    {
        $this->isOpen = false;
    }

    public function onPlanCancelled(PlanCancelled $event): void
    {
        $this->isOpen = false;
    }

    public function onPlanProgressChanged(PlanProgressChanged $event): void
    {
        if ($event->countedAtMicroseconds >= $this->countedAtMicroseconds) {
            $this->number = $event->planNumber;
            $this->hasFinished = $event->hasFinished;
            $this->total = $event->total;
            $this->countedAtMicroseconds = $event->countedAtMicroseconds;
        }
    }
}
