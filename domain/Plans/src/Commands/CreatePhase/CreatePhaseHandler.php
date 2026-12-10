<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePhase;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;

#[Handles(CreatePhaseCommand::class)]
final readonly class CreatePhaseHandler extends CommandHandler
{
    /**
     * Creates the phase in the plan.
     */
    public function handle(Plan $plan, CreatePhaseData $data): Phase
    {
        return Phase::create($plan, $data);
    }
}
