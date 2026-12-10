<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Projects\Contracts\ProjectOwned;
use App\Projects\Exceptions\CrossProjectEdge;
use Domain\Tasks\Dtos\TaskSummary;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;

/**
 * Checks that tasks named by id exist and may be read by whoever acts in this request. It changes nothing; a check
 * that passed says so for that moment only.
 *
 * @deprecated
 */
interface TaskVisibility
{
    /**
     * @throws TaskMissing
     */
    public function requireVisible(string $taskId): void;

    /**
     * The task, once whoever acts in this request may read it.
     *
     * @throws TaskMissing
     */
    public function visibleTask(string $taskId): Task;

    /**
     * Every id must be there, or the whole check fails; it never passes for some of them.
     *
     * @param  string|list<string>  ...$taskIds
     *
     * @throws TaskMissing
     */
    public function requireAllVisible(array|string ...$taskIds): void;

    /**
     * Every id must be there and each task of the project of the record it joins, or the whole check fails.
     *
     * @param  string|list<string>  ...$taskIds
     *
     * @throws TaskMissing
     * @throws CrossProjectEdge
     */
    public function requireAllVisibleBeside(ProjectOwned $joined, array|string ...$taskIds): void;

    /**
     * The number and title of each task, in the order of the ids.
     *
     * @param  string|list<string>  ...$taskIds
     * @return list<TaskSummary>
     *
     * @throws TaskMissing
     */
    public function summaries(array|string ...$taskIds): array;
}
