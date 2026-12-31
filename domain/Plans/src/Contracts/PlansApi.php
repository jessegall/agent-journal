<?php

declare(strict_types=1);

namespace Domain\Plans\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Plans;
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
     * @param  list<array{title: string, goal: string, tasks?: list<array{title: string, brief: string}>}>  $phases
     * @param  PlanApproval  $approval
     * @param  Option<array{approvalId: string, subject: RecordReference}>  $ahead
     * @return PlanContract
     */
    public function write(
        string $agentActorId,
        string $title,
        string $brief,
        string $projectId,
        array $phases,
        PlanApproval $approval = PlanApproval::LeftToUser,
        Option $ahead = new None(),
    ): PlanContract;

    /**
     * Adds phases with their tasks at a plan's end.
     *
     * @param  string  $planId
     * @param  string  $projectId
     * @param  list<array{title: string, goal: string, tasks?: list<array{title: string, brief: string}>}>  $phases
     * @param  PlanApproval  $approval
     * @param  Option<array{approvalId: string, subject: RecordReference}>  $ahead
     * @return PlanContract
     */
    public function addPhases(
        string $planId,
        string $projectId,
        array $phases,
        PlanApproval $approval = PlanApproval::LeftToUser,
        Option $ahead = new None(),
    ): PlanContract;

    /**
     * Creates tasks at the end of a phase of a plan.
     *
     * @param  string  $planId
     * @param  string  $phaseId
     * @param  string  $projectId
     * @param  list<array{title: string, brief: string}>  $tasks
     * @param  PlanApproval  $approval
     * @param  Option<array{approvalId: string, subject: RecordReference}>  $ahead
     * @return PlanContract
     */
    public function addTasks(
        string $planId,
        string $phaseId,
        string $projectId,
        array $tasks,
        PlanApproval $approval = PlanApproval::LeftToUser,
        Option $ahead = new None(),
    ): PlanContract;

    /**
     * Keeps the signed-in user's yes to a plan about the record that is not written yet, and gives its id; asked twice it
     * gives the same while no plan used it.
     */
    public function approveAhead(RecordReference $subject): string;

    /**
     * Takes back a yes given ahead, as the signed-in user; the plan it approved waits for a user at its next change.
     */
    public function withdrawApproval(string $approvalId): void;
}
