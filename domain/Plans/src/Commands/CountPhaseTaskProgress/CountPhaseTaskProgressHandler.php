<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CountPhaseTaskProgress;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Support\Plan\PlanProgressCount;
use PhpOption\Option;

#[RunContext(CommandEntry::Application, 'fact delivery')]

/**
 * Counts the task's move in the phase holding it and in its plan, under the plan's lock taken through the phase, so
 * two changes in one plan count one after the other; a task in no phase counts nowhere.
 */
final readonly class CountPhaseTaskProgressHandler extends PlanCommandHandler
{
    /**
     * @param  PhaseResolver<Option<Phase>>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Load('plan'), Scoped(PhaseResolver::HOLDING_TASK)]
        private PhaseResolver $phase,

    ) {}

    public function handle(CountPhaseTaskProgressCommand $command): void
    {
        $holder = $this->phase->resolve();

        if ($holder->isEmpty()) {
            return;
        }

        $phase = $holder->get();
        $plan = $phase->plan;
        $phaseProgress = PlanProgressCount::afterMove($phase->progress, $command->previousStatus, $command->enteredStatus);
        $planProgress = PlanProgressCount::afterMove($plan->progress, $command->previousStatus, $command->enteredStatus);

        $phase->recordProgress($phaseProgress);
        $plan->recordProgress($planProgress);
    }
}
