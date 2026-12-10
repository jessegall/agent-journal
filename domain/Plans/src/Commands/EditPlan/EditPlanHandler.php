<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\EditPlan;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\MarkApprovalHistorical\MarkApprovalHistoricalCommand;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Generator;

#[Atomic]
final readonly class EditPlanHandler extends PlanCommandHandler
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
     * Gives the plan its new text as a new revision; an approval of the earlier content stays recorded but becomes
     * historical.
     *
     *
     * @return Generator<int, MarkApprovalHistoricalCommand, mixed, int>
     *
     * @throws PlanRevisionChanged
     */
    public function handle(EditPlanCommand $command): Generator
    {
        $plan = $this->plan->resolve();

        $plan->assertEditableAtRevision($command->expectedRevision);
        $plan->describe(
            $command->title ?? $plan->title,
            $command->brief ?? $plan->brief,
            $command->type ?? $plan->type,
        );

        yield new MarkApprovalHistoricalCommand($plan->id);

        return $plan->revision;
    }
}
