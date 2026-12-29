<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use Domain\Tasks\Dto\DecidedPriority;

/**
 * What another domain adds that decides the priority of some tasks in place of the number of their own.
 */
interface TaskPrioritySource
{
    /**
     * The priority decided for each of the tasks this domain decides one for, by the task's id.
     *
     * @param  list<string>  $taskIds
     * @return array<string, DecidedPriority>
     */
    public function prioritiesOf(array $taskIds): array;
}
