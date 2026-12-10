<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use Domain\Tasks\Dtos\TaskProgress;
use Domain\Tasks\Resources\TaskResource;

/**
 * Counts how far tasks named by id have got, for a domain that groups tasks without reading them.
 *
 * @deprecated
 */
interface TaskProgressCounter
{
    /**
     * How far the tasks have got, counted from the resources the caller read.
     *
     * @param  iterable<TaskResource>  $tasks
     */
    public function progressOf(iterable $tasks): TaskProgress;

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, list<string>>  $taskIdGroups
     * @return array<TKey, TaskProgress>
     */
    public function progressByGroup(array $taskIdGroups): array;
}
