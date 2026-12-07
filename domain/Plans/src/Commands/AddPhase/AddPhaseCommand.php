<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhase;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Data\Attributes\Rules\OneLine;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Adds a phase after the plan's last one and answers its id; the phase takes the plan's next phase number.
 *
 * @extends PlanCommand<RecordIdentity>
 */
#[HandledBy(AddPhaseHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Create)]
final readonly class AddPhaseCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        #[Required, OneLine, Max(Plan::TITLE_CHARACTER_LIMIT)]
        public string $title,
    ) {}
}
