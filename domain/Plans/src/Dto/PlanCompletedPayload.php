<?php

declare(strict_types=1);

namespace Domain\Plans\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\Models\Plan;
use Domain\Scripts\Attributes\Help;
use Domain\Scripts\ScriptsDomain;

/**
 * What a script reads as event when a plan is completed.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
final class PlanCompletedPayload extends JournalDto
{
    public function __construct(
        #[Help('plans.scripting.plan_completed_payload.number')]
        public readonly int $number,
        #[Help('plans.scripting.plan_completed_payload.title')]
        public readonly string $title,
    ) {}

    /**
     * The values of the plan.
     */
    public static function fromPlan(Plan $plan): self
    {
        return new self($plan->number, $plan->title);
    }
}
