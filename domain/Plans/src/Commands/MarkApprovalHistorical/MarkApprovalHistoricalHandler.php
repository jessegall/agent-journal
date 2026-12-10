<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\MarkApprovalHistorical;

use Domain\Plans\Commands\Support\PlanCommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

/**
 * Marks the plan's current approval historical.
 */
final readonly class MarkApprovalHistoricalHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('currentApproval')]
        private PlanResolver $plan,

    ) {}

    public function handle(MarkApprovalHistoricalCommand $command): void
    {
        $plan = $this->plan->resolve();

        $plan->currentApproval?->markHistorical();
    }
}
