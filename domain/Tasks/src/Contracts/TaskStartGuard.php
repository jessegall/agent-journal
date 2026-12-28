<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Options\Option;
use Domain\Tasks\Dto\TaskHold;

/**
 * What another domain adds that can hold a task back, such as a plan the user has not approved yet.
 */
interface TaskStartGuard
{
    /**
     * Why work on the task cannot start yet; none when it can.
     *
     * @param  string  $taskId
     * @return Option<TaskHold>
     */
    public function holdOf(string $taskId): Option;

    /**
     * The ids held back among the given tasks.
     *
     * @param  list<string>  $taskIds
     * @return list<string>
     */
    public function heldIds(array $taskIds): array;
}
