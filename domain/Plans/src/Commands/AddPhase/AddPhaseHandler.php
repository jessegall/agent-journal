<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhase;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanStructureEditor;

/**
 * Adds the phase under the plan's row lock, so two phases added at once get two numbers.
 */
final readonly class AddPhaseHandler extends PlanCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private PlanStructureEditor $structure,

    ) {}

    public function handle(AddPhaseCommand $command): string
    {
        $plan = $this->plan->ofId($command->planId)->refusing(PlanMissing::withId($command->planId))->one()->resolve();

        return $this->structure->addPhase($plan, $command->title)->getKey();
    }
}
