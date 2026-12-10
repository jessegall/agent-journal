<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RequestPlanChanges;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\SettlePlanReview\SettlePlanReviewCommand;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\PlanResolver;
use Generator;

#[Atomic]
final readonly class RequestPlanChangesHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private PlanResolver $plan,

    ) {}

    /**
     * The edition's id, sent back with the reason as the plan's visible changes-requested note.
     *
     * @return Generator<int, SettlePlanReviewCommand, mixed, PlanReviewEdition>
     *
     * @throws PlanReviewRefused
     */
    public function handle(RequestPlanChangesCommand $command): Generator
    {
        $plan = $this->plan->resolve();

        $edition = $plan->numberedReview($command->editionNumber)
            ->getOrThrow(PlanReviewRefused::notReviewing($plan->number, $plan->status->value));

        $edition->assertRequestedFor($plan);
        $edition->requestChanges($command->actor(), $command->requestKey, $command->reason);

        yield new SettlePlanReviewCommand($plan->id, $edition->id, PlanReviewStatus::ChangesRequested);

        return $edition;
    }
}
