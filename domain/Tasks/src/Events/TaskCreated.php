<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

/**
 * A task was created.
 */
final readonly class TaskCreated implements TaskRecordEvent
{
    /**
     * @param  string  $taskId
     * @param  int  $number
     * @param  list<string>  $projectIds  the project of the task; empty for one outside every project
     */
    public function __construct(public string $taskId, public int $number, public array $projectIds) {}
}
