<?php

declare(strict_types=1);

namespace Domain\Plans\Support\States;

use App\Actors\ActorReference;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\Decisions\WorkPlacement;
use App\States\Enums\PlacementMode;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use Domain\Plans\Events\PlanReviewRequested;
use Domain\Plans\Events\PlanWorkAccepted;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;
use Generator;

#[StateType('plans.root', schemaVersion: 1)]
final class PlanRootState extends SessionRootState
{
    public function __construct(SessionStart $start, private readonly StateBuilder $states)
    {
        parent::__construct($start);
    }

    /**
     * @return Generator<int, AgentState>
     */
    public function onPlanReviewRequested(PlanReviewRequested $event): Generator
    {
        if (array_any($event->reviewers, fn (ActorReference $reader) => $reader->isAgentOf($this->target->agentId))) {
            yield $this->states->make(new PlanReviewStart($event->planId, $event->planNumber));
        }
    }

    public function onPlanWorkAccepted(PlanWorkAccepted $event): WorkPlacement
    {
        $start = new PlanWorkStart($event->planId);
        $work = $this->states->makeAs(WorkOnPlansState::class, $start);

        return new WorkPlacement($work, PlacementMode::Activate);
    }
}
