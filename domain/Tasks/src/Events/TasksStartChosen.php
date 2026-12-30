<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

/**
 * Whether the journal starts these open tasks by itself was chosen for all of them at once.
 */
final readonly class TasksStartChosen implements TaskRecordEvent
{
    /**
     * @param  list<string>  $taskIds
     * @param  list<string>  $projectIds  the projects of the tasks
     */
    public function __construct(public array $taskIds, public array $projectIds) {}
}
