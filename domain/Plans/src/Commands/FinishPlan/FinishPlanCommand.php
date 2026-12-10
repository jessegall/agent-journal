<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\FinishPlan;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Finishes a started plan whose tasks are all finished or cancelled, with a note of what it achieved.
 *
 * @extends PlanCommand<null>
 */
#[Authorize(PlanPolicy::class, AccessType::Update)]
final readonly class FinishPlanCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        public int $expectedRevision,
        public string $note,
    ) {}
}
