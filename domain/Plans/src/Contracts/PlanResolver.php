<?php

declare(strict_types=1);

namespace Domain\Plans\Contracts;

use App\CommandRules\Enums\ReadView;
use App\Exceptions\AgentActorRequired;
use App\Http\Components\Collection\LayoutRowData;
use Domain\Plans\Exceptions\PhaseMissing;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Values\AssignedPlanFilters;
use Domain\Plans\Values\AssignedPlanList;
use Domain\Plans\Values\PhaseDetails;
use Domain\Plans\Values\PlanDetails;
use Domain\Plans\Values\PlanFilters;
use Domain\Plans\Values\PlanList;

/**
 * One page of plan cards for whoever acts in this request, with the selected plan; every agent and the user read every
 * plan, but a read needs someone acting.
 */
interface PlanResolver
{
    public const int TASKS_PER_READ = 50;

    /**
     * The plans that match the filters.
     */
    public function list(PlanFilters $filters): PlanList;

    /**
     * The rows shown in the window for these filters.
     *
     * @return list<LayoutRowData>
     */
    public function preview(PlanFilters $filters, int $limit): array;

    /**
     * The plans the calling agent holds directly, read in one snapshot; holding a phase or a task of a plan does not
     * count.
     *
     * @throws AgentActorRequired
     */
    public function assignedToCaller(AssignedPlanFilters $filters): AssignedPlanList;

    /**
     * The plan with the task references of its phases from the offset, at most 50.
     *
     * @throws PlanMissing
     */
    public function plan(string $planId, ReadView $view, int $taskOffset = 0): PlanDetails;

    /**
     * @throws PhaseMissing
     */
    public function phase(string $phaseId): PhaseDetails;
}
