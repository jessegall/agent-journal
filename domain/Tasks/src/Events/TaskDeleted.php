<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Tasks\Models\Task;
use Override;

/**
 * A task was deleted with its log.
 */
final readonly class TaskDeleted implements RecordDeletedEvent, TaskRecordEvent
{
    /**
     * @param  string  $taskId
     * @param  int  $number
     * @param  list<string>  $projectIds  the project of the task; empty for one outside every project
     * @param  Option<string>  $holderId  the actor that had the task; none for a task of nobody
     */
    public function __construct(
        public string $taskId,
        public int $number,
        public array $projectIds,
        public Option $holderId = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Task::class, $this->taskId);
    }
}
