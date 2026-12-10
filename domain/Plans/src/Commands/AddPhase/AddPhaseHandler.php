<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhase;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\MarkApprovalHistorical\MarkApprovalHistoricalCommand;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Generator;

/**
 * Adds the phase under the plan's row lock, so two phases added at once get two numbers.
 */
#[Atomic]
final readonly class AddPhaseHandler extends PlanCommandHandler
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
     * @return Generator<int, MarkApprovalHistoricalCommand, mixed, Phase>
     */
    public function handle(AddPhaseCommand $command): Generator
    {
        $plan = $this->plan->resolve();

        $plan->assertNotUnderReview();

        yield new MarkApprovalHistoricalCommand($plan->id);

        return $plan->createPhase($command->title);
    }
}
