<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AttachPlanReviewer;

use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;

/**
 * The review goes on the reviewer's stack; a reviewer that works on no stack, such as a user, gets nothing pushed.
 */
final readonly class AttachPlanReviewerHandler extends PlanCommandHandler
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(AttachPlanReviewerCommand $command): void
    {
        $review = $this->states->make(new PlanReviewStart($command->planId, $command->planNumber));
        $this->stacks->pushFor($command->reviewer, $review);
    }
}
