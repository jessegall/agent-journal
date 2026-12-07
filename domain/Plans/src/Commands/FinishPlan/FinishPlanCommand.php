<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\FinishPlan;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Finishes a started plan whose tasks are all finished or cancelled, with a note of what it achieved.
 *
 * @extends PlanCommand<null>
 */
#[HandledBy(FinishPlanHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Edit)]
final readonly class FinishPlanCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        public int $expectedRevision,
        #[Required, Max(Plan::NOTE_CHARACTER_LIMIT)]
        public string $note,
    ) {}
}
