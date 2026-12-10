<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\MarkApprovalHistorical;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

/**
 * Marks the plan's current approval historical.
 *
 * @deprecated
 */
final readonly class MarkApprovalHistoricalHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentApproval')]
        private PlanResolver $plan,

    ) {}

    public function handle(MarkApprovalHistoricalCommand $command): void
    {
        $plan = $this->plan->byId($command->planId)->resolve();

        $plan->currentApproval?->markHistorical();
    }
}
