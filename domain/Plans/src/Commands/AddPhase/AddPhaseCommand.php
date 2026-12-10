<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhase;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Data\Attributes\Rules\OneLine;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Adds a phase after the plan's last one and answers its id; the phase takes the plan's next phase number.
 *
 * @extends PlanCommand<RecordIdentity>
 */
#[Authorize(PlanPolicy::class, AccessType::Create)]
final readonly class AddPhaseCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        #[OneLine]
        public string $title,
    ) {}
}
