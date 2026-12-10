<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhase;

use App\Data\Attributes\Rules\OneLine;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;

/**
 * Adds a phase after the plan's last one and answers its id; the phase takes the plan's next phase number.
 *
 * @extends PlanCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class AddPhaseCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        #[OneLine]
        public string $title,
    ) {}
}
