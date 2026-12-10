<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApprovePlanReview;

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
final readonly class ApprovePlanReviewHandler extends PlanCommandHandler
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
     * The approved edition's id, its decider, time and fingerprint being the receipt.
     *
     * @return Generator<int, SettlePlanReviewCommand, mixed, PlanReviewEdition>
     *
     * @throws PlanReviewRefused
     */
    public function handle(ApprovePlanReviewCommand $command): Generator
    {
        $plan = $this->plan->resolve();

        $edition = $plan->numberedReview($command->editionNumber)
            ->getOrThrow(PlanReviewRefused::notReviewing($plan->number, $plan->status->value));

        $edition->assertRequestedFor($plan);
        $edition->approve($command->actor(), $command->requestKey);

        yield new SettlePlanReviewCommand($plan->id, $edition->id, PlanReviewStatus::Approved);

        return $edition;
    }
}
