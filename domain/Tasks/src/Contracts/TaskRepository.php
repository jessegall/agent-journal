<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Shell\Enums\ReadView;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Exceptions\AgentActorRequired;
use Domain\Tasks\Data\TaskDetails;
use Domain\Tasks\Dtos\TaskFilters;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Dtos\TaskSummary;
use Domain\Tasks\Exceptions\TaskMissing;
use PhpOption\Option;

/**
 * The tasks whoever acts may see: a numbered page by search and states, each with its holder and its run, one task in
 * the view asked for, and the tasks the calling agent holds directly.
 */
interface TaskRepository
{
    /**
     * The tasks that match the filters.
     */
    public function list(TaskFilters $filters): TaskList;

    /**
     * One task in the view asked for; a task the actor may not see reads like a missing one.
     *
     * @throws TaskMissing
     */
    public function details(string $taskId, ReadView $view): TaskDetails;

    /**
     * The tasks the calling agent holds directly, terminal ones included, read in one snapshot; running, creating or
     * holding the task's plan does not count.
     *
     * @throws AgentActorRequired
     */
    public function assignedToCaller(TaskFilters $filters): TaskList;

    /**
     * The tasks this holder holds directly, terminal ones included, read in one snapshot.
     */
    public function assignedTo(AssigneeIdentity $holder, TaskFilters $filters): TaskList;

    /**
     * The task the calling agent is working on now: the highest unfinished task frame on its stack, covered or not.
     *
     * @return Option<TaskSummary> none when the stack holds no live task frame or is closed
     *
     * @throws AgentActorRequired
     */
    public function currentForCaller(): Option;
}
