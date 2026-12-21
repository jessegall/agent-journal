<?php

declare(strict_types=1);

namespace Domain\Delegation\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * Hands the task a subagent is started for to that subagent, given by the part of the journal that keeps the tasks.
 */
interface DispatchedTaskSource
{
    /**
     * The id of the task of the name; refused when the parent may not give it to a subagent.
     *
     * @param  string  $name  the id of the task, or its number such as task:12
     * @param  Actor  $parent
     * @return string
     */
    public function idGivenBy(string $name, Actor $parent): string;

    /**
     * What the subagent reads of the task below its work.
     */
    public function textOf(string $taskId): string;

    /**
     * Makes the task the subagent's.
     */
    public function giveTo(string $taskId, string $subagentActorId): void;
}
