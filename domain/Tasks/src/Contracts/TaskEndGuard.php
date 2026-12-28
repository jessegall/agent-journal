<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Tasks\Dto\TaskHold;

/**
 * What another domain adds that can keep a task from being marked done, such as a check nobody did yet. A task can always
 * be cancelled.
 */
interface TaskEndGuard
{
    /**
     * Why the actor cannot mark the task done yet; none when it can.
     *
     * @param  string  $taskId
     * @param  Actor  $actor  who marks it done
     * @return Option<TaskHold>
     */
    public function endHoldOf(string $taskId, Actor $actor): Option;
}
