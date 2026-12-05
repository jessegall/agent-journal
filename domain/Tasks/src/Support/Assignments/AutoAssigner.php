<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Assignments;

use App\Actors\ActorReference;
use App\Assignments\Contracts\AssignmentCandidates;
use App\Assignments\Contracts\AssignmentQuery;
use App\Assignments\Contracts\AutoAssigner as AutoAssignerContract;
use App\Support\Data\RecordIdentity;
use App\Support\OrderedRecordIds;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Exceptions\TaskNotOpenForAssignment;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskType;
use Illuminate\Container\Attributes\Scoped;

/**
 * Picks the open tasks nobody holds from candidates, in the candidates's order, and confirms one is still open when it is
 * assigned. Who receives them is no concern of it.
 */
#[Scoped]
final readonly class AutoAssigner implements AutoAssignerContract
{
    public function __construct(private AssignmentQuery $assignments) {}

    public function pick(ActorReference $assignee, AssignmentCandidates $candidates, int $capacity): OrderedRecordIds
    {
        $members = $candidates->members();
        $assignedIds = $this->assignments->assignedIds(TaskType::linkType());

        return Task::resolveCandidates(
            $members,
            $assignedIds,
            $capacity,
        );
    }

    /**
     * @throws TaskMissing
     * @throws TaskNotOpenForAssignment
     */
    public function requireCandidate(RecordIdentity $record): void
    {
        $task = Task::findLockedById($record->id);

        if (! $task->isOpenForAssignment()) {
            throw TaskNotOpenForAssignment::forTask($task->number, $task->status->value);
        }
    }
}
