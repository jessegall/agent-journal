<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Plans\Events\PlanReviewRequested;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;

/**
 * Puts the review on each reviewer's stack in the same transaction as the request, so both commit or neither does; a
 * reviewer that works on no stack, such as a user, gets nothing pushed.
 */
#[InCommandTransaction]
final readonly class PushPlanReviewState implements Listener
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(PlanReviewRequested $event): void
    {
        foreach ($event->reviewers as $reviewer) {
            $review = $this->states->make(new PlanReviewStart($event->planId, $event->planNumber));
            $this->stacks->pushFor($reviewer, $review);
        }
    }
}
