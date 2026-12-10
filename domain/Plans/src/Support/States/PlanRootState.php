<?php

declare(strict_types=1);

namespace Domain\Plans\Support\States;

use App\Actors\ActorReference;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\Decisions\WorkPush;
use App\States\Enums\PushMode;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use Domain\Plans\Events\PlanReviewRequested;
use Domain\Plans\Events\PlanWorkAccepted;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;
use Generator;

/**
 * @deprecated
 */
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
        if ($this->isReviewRequestedOfAgent($event->reviewers)) {
            yield $this->states->make(new PlanReviewStart($event->planId, $event->planNumber));
        }
    }

    /** @param list<ActorReference> $reviewers */
    private function isReviewRequestedOfAgent(array $reviewers): bool
    {
        return array_any($reviewers, fn (ActorReference $reader) => $reader->isAgentOf($this->target->agentId));
    }

    public function onPlanWorkAccepted(PlanWorkAccepted $event): WorkPush
    {
        $start = new PlanWorkStart($event->planId);
        $work = $this->states->makeAs(WorkOnPlansState::class, $start);

        return new WorkPush($work, PushMode::Activate);
    }
}
