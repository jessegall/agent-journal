<?php

declare(strict_types=1);

namespace Domain\Plans\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Plans;
use Domain\Plans\Dto\PlannedPhase;
use Domain\Plans\Dto\PlannedTask;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\PlanFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The plans as other domains look them up.
 *
 * @extends ResourceApi<PlanContract, PlanFilters>
 */
#[Scoped]
#[Bind(Plans\PlansApi::class)]
interface PlansApi extends ResourceApi
{
    /**
     * Writes a plan of the agent with its phases and tasks at once; it waits for a user unless the signed-in one's yes
     * comes with it.
     *
     * @param  string  $agentActorId
     * @param  string  $title
     * @param  string  $brief
     * @param  string  $projectId  the project its tasks are for
     * @param  list<PlannedPhase>  $phases
     * @param  PlanApproval  $approval
     * @return PlanContract
     */
    public function write(
        string $agentActorId,
        string $title,
        string $brief,
        string $projectId,
        array $phases,
        PlanApproval $approval = PlanApproval::LeftToUser,
    ): PlanContract;

    /**
     * Adds phases with their tasks at a plan's end.
     *
     * @param  string  $planId
     * @param  string  $projectId
     * @param  list<PlannedPhase>  $phases
     * @param  PlanApproval  $approval
     * @return PlanContract
     */
    public function addPhases(
        string $planId,
        string $projectId,
        array $phases,
        PlanApproval $approval = PlanApproval::LeftToUser,
    ): PlanContract;

    /**
     * Creates tasks at the end of a phase of a plan.
     *
     * @param  string  $planId
     * @param  string  $phaseId
     * @param  string  $projectId
     * @param  list<PlannedTask>  $tasks
     * @param  PlanApproval  $approval
     * @return PlanContract
     */
    public function addTasks(
        string $planId,
        string $phaseId,
        string $projectId,
        array $tasks,
        PlanApproval $approval = PlanApproval::LeftToUser,
    ): PlanContract;
}
