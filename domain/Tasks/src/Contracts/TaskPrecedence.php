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
     * The groups that hold some of the tasks the actor may take, the first group first, each in its own order.
     *
     * @param  string  $actorId
     * @param  list<string>  $openTaskIds
     * @return list<TaskGroup>
     */
    public function groupsOf(string $actorId, array $openTaskIds): array;
}
