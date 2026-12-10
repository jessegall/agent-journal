<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\EditPlan;

use App\Data\Attributes\Rules\OneLine;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\PlanCommand;

/**
 * Gives a plan a new title, brief or type, refused when the plan moved past the revision the caller read; answers
 * the new revision. What is left out stays as it is.
 *
 * @extends PlanCommand<int>
 *
 * @deprecated
 */
final readonly class EditPlanCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        public int $expectedRevision,
        #[OneLine]
        public string|null $title = null,
        public string|null $brief = null,
        public PlanType|null $type = null,
    ) {}
}
