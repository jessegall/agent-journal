<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Dto\TaskCheckOutcome;

/**
 * Runs the command a blocked task waits on.
 */
interface TaskCheck
{
    /**
     * Refuses a check the actor cannot run.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId  the project of the task
     * @return void
     */
    public function assertCanRun(Actor $actor, Option $projectId = new None()): void;

    /**
     * Runs the command and says whether it passes, and why it could not run.
     *
     * @param  Actor  $actor
     * @param  string  $command
     * @param  Option<string>  $projectId  the project of the task
     * @return TaskCheckOutcome
     */
    public function run(Actor $actor, string $command, Option $projectId = new None()): TaskCheckOutcome;
}
