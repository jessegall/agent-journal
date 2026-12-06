<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\Support;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Exceptions\PlanUnderReview;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

/**
 * The base of every Plans handler, with the revision lock editing, cancelling and finishing a plan share.
 */
abstract readonly class PlanCommandHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private PlanResolver $planResolver) {}

    /**
     * The plan locked for a structural change, refused when it is no longer at the revision the caller read.
     *
     * @throws PlanRevisionChanged
     * @throws PlanUnderReview
     */
    final protected function lockPlanAtRevision(string $planId, int $expectedRevision): Plan
    {
        $plan = $this->planResolver->lockedForChange($planId)->resolve();

        if ($plan->revision !== $expectedRevision) {
            throw PlanRevisionChanged::for($plan->number, $expectedRevision, $plan->revision);
        }

        return $plan;
    }
}
