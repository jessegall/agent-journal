<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use Domain\Tasks\Dto\PlannedWait;
use App\Engine\Actors\Contracts\Actor;
use Domain\Tasks\Resources\TaskResource;

/**
 * The check an agent asks for, which runs only once its user approved it. Its waits name what was approved.
 */
interface ApprovedTaskCheck extends TaskWaitSource
{
    /**
     * Asks for the command to be checked for the task and gives the wait for it; the same check of the task keeps what
     * was approved.
     */
    public function request(Actor $actor, TaskResource $task, string $command): PlannedWait;

    /**
     * Stops these checks, so their commands run no more.
     *
     * @param  list<string>  $subjectIds
     */
    public function end(array $subjectIds): void;
}
