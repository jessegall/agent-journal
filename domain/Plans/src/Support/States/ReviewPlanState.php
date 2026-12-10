<?php

declare(strict_types=1);

namespace Domain\Plans\Support\States;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\StopRequested;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Decisions\StateReplyDecision;
use App\States\References\SubjectReference;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Events\PlanReviewCancelled;
use Domain\Plans\Events\PlanReviewDecided;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;

/**
 * An agent asked to review a plan: its instruction is the review, and it may not stop until the review is decided or
 * cancelled. It only nudges; the plan itself refuses changes while it is under review.
 *
 * @deprecated
 */
#[StateType('plans.review', schemaVersion: 1)]
final class ReviewPlanState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    private bool $isReviewing = true;

    private readonly string $planId;

    private readonly int $number;

    public function __construct(PlanReviewStart $start)
    {
        $this->planId = $start->planId;
        $this->number = $start->number;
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
        return ! $this->isReviewing;
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->isReviewing;
    }

    public function instruction(): AgentText
    {
        return $this->reviewText();
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof PlanEvent || $event->planId === $this->planId;
    }

    // ----------[ Hooks ]----------

    /**
     * The review holds every stop until it is decided or cancelled.
     */
    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        return StateReplyDecision::deny($this->reviewText());
    }

    // ----------[ Events ]----------

    public function onPlanReviewDecided(PlanReviewDecided $event): void
    {
        $this->isReviewing = false;
    }

    public function onPlanReviewCancelled(PlanReviewCancelled $event): void
    {
        $this->isReviewing = false;
    }

    // ----------[ Internals ]----------

    private function reviewText(): AgentText
    {
        return AgentText::of('plans.review', ['plan' => $this->number]);
    }
}
