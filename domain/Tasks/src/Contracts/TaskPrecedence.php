<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use Domain\Tasks\Dto\TaskGroup;

/**
 * What another domain adds that puts some tasks of an actor before its other tasks, such as a plan that has started.
 */
interface TaskPrecedence
{
    /**
     * For each actor the groups that hold some of the tasks it may take, the first group first, each in its own order.
     *
     * @param  array<string, list<string>>  $openTaskIds  by the actor's id
     * @return array<string, list<TaskGroup>> by the actor's id
     */
    public function groupsOfEach(array $openTaskIds): array;
}
