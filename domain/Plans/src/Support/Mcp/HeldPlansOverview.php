<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Mcp;

use App\Mcp\Contracts\OverviewContribution;
use App\Mcp\Data\OverviewSection;
use App\Support\NumberedPage;
use Domain\Plans\Contracts\PlanSource;
use Domain\Plans\Dtos\AssignedPlanSelection;
use Domain\Plans\Enums\PlanStatus;

/**
 * The plans section of the caller's overview: how many unfinished plans it holds, and the call that lists them.
 *
 * @deprecated
 */
final readonly class HeldPlansOverview implements OverviewContribution
{
    public function __construct(private PlanSource $plans) {}

    public function section(): string
    {
        return 'plans';
    }

    public function read(): OverviewSection
    {
        $unfinished = collect(PlanStatus::cases())->reject(fn (PlanStatus $status) => $status->hasEnded())->all();
        $states = array_values($unfinished);

        $held = $this->plans->assignedToCaller(
            new AssignedPlanSelection(states: $states, page: new NumberedPage(1, 1)),
        )->total;

        $stateNames = array_map(fn (PlanStatus $status) => $status->value, $states);

        return OverviewSection::held('Plans you hold', $held, 'plans_assigned', $stateNames);
    }
}
