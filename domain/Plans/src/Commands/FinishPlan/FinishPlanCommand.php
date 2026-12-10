<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\FinishPlan;

use Domain\Plans\PlanCommand;

/**
 * Finishes a started plan whose tasks are all finished or cancelled, with a note of what it achieved.
 *
 * @extends PlanCommand<null>
 *
 * @deprecated
 */
final readonly class FinishPlanCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        public int $expectedRevision,
        public string $note,
    ) {}
}
