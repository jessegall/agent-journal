<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Options\Option;

/**
 * What another domain adds that can hold a task back, such as a plan the user has not approved yet.
 */
interface TaskStartGuard
{
    /**
     * Why work on the task cannot start yet; none when it can.
     *
     * @param  string  $taskId
     * @return Option<string>
     */
    public function holdOf(string $taskId): Option;
}
