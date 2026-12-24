<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePlan;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Resources\PlanResource;

/**
 * Creates a draft plan with the next plan number.
 *
 * @extends PlanCommand<PlanResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class CreatePlanCommand extends PlanCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreatePlanData $data,
    ) {}
}
