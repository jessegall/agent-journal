<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\CommandRules\Enums\ReadView;
use App\Exceptions\AgentActorRequired;
use App\Http\Components\Collection\LayoutRowData;
use Domain\Tasks\Data\TaskDetails;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Values\TaskFilters;
use Domain\Tasks\Values\TaskList;
use Domain\Tasks\Values\TaskSummary;
use PhpOption\Option;

/**
 * The tasks whoever acts may see: a numbered page by search and states, each with its holder and its run, one task in
 * the view asked for, and the tasks the calling agent holds directly.
 */
interface TaskResolver
{
    /**
     * The tasks that match the filters.
     */
    public function list(TaskFilters $filters): TaskList;

    /**
     * The rows shown in the window for these filters.
     *
     * @return list<LayoutRowData>
     */
    public function preview(TaskFilters $filters, int $limit): array;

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
     * The task the calling agent is working on now: the highest unfinished task frame on its stack, covered or not.
     *
     * @return Option<TaskSummary> none when the stack holds no live task frame or is closed
     *
     * @throws AgentActorRequired
     */
    public function currentForCaller(): Option;
}
