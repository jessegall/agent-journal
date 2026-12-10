<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseProgress;

use Domain\Plans\Commands\Support\PlanCommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;

/**
 * Keeps the counts on the phase.
 */
final readonly class RecordPhaseProgressHandler extends PlanCommandHandler
{
    /**
     * @param  PhaseResolver<Phase>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private PhaseResolver $phase,

    ) {}

    public function handle(RecordPhaseProgressCommand $command): void
    {
        $phase = $this->phase->resolve();

        $phase->recordProgress($command->progress);
    }
}
