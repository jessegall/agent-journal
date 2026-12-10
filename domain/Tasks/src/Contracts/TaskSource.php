<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Shell\Enums\ReadView;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Exceptions\AgentActorRequired;
use Domain\Tasks\Dtos\TaskDetail;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Exceptions\TaskMissing;

/**
 * The tasks whoever acts may see: a numbered page by search and states, each with its holder and its run, one task in
 * the view asked for, and the tasks the calling agent holds directly.
 *
 * @deprecated
 */
interface TaskSource
{
    /**
     * The tasks that match the filters.
     */
    public function list(TaskListSelection $filters): TaskList;

    /**
     * One task in the view asked for; a task the actor may not see reads like a missing one.
     *
     * @throws TaskMissing
     */
    public function details(string $taskId, ReadView $view): TaskDetail;

    /**
     * The tasks the calling agent holds directly, terminal ones included, read in one snapshot; running, creating or
     * holding the task's plan does not count.
     *
     * @throws AgentActorRequired
     */
    public function assignedToCaller(TaskListSelection $filters): TaskList;

    /**
     * The tasks this holder holds directly, terminal ones included, read in one snapshot.
     */
    public function assignedTo(AssigneeIdentity $holder, TaskListSelection $filters): TaskList;
}
