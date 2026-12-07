<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePlan;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Data\Attributes\Rules\OneLine;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Creates a planned plan of a project with its title, brief and type and answers its id; it records who created it.
 *
 * @extends PlanCommand<RecordIdentity>
 */
#[HandledBy(CreatePlanHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Create)]
final readonly class CreatePlanCommand extends PlanCommand implements ProjectTarget
{
    public function __construct(
        public string $projectId,
        public PlanType $type,
        #[Required, OneLine, Max(Plan::TITLE_CHARACTER_LIMIT)]
        public string $title,
        #[Required, Max(Plan::BRIEF_CHARACTER_LIMIT)]
        public string $brief,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
