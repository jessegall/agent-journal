<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseProgress;

use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;

/**
 * Keeps the counts on the phase.
 *
 * @deprecated
 */
final readonly class RecordPhaseProgressHandler extends PlanCommandHandler
{
    /**
     * @param  PhaseResolver<Phase>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private PhaseResolver $phase,

    ) {}

    public function handle(RecordPhaseProgressCommand $command): void
    {
        $phase = $this->phase->byId($command->phaseId)->resolve();

        $phase->recordProgress($command->progress);
    }
}
