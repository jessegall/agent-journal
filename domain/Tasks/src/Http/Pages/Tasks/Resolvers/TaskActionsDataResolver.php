<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Agents\Enums\AccessType;
use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Commands\Support\ResolvesTaskWaits;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Requests\TaskRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * What the caller may do with the task now: start it when the run policy lets them create a run, the task is open or
 * blocked and its waits are met; block, finish or cancel its run while they hold the run's edit.
 *
 * @extends PageDataResolver<TaskActionsData>
 */
#[Scoped]
final class TaskActionsDataResolver extends PageDataResolver
{
    use ResolvesTaskWaits;

    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskVisibility $visibility,
        private readonly Gate $gate,
    ) {}

    protected function resolveValue(): TaskActionsData
    {
        $task = $this->visibility->visibleTask($this->request->targetId());

        $canCreate = $this->gate->allows(AccessType::StartRun->ability(), $task);
        $canEditRun = $this->gate->allows(AccessType::ChangeRun->ability(), $task);
        $offersStart = ! $task->status->hasEnded() && $task->status !== TaskStatus::Started;

        $startReason = match (true) {
            $this->unmetPrerequisiteIdsOf($task) !== [] => "Task {$task->number} waits for other tasks to finish.",
            ! $canCreate => 'You may not start this task.',
            default => null,
        };

        $payloads = array_filter([
            'offersStart' => $offersStart,
            'canStart' => $offersStart && $startReason === null,
            'canBlock' => $canEditRun && $task->status === TaskStatus::Started,
            'canCancel' => $canEditRun && ! $task->status->hasEnded(),
            'canFinish' => $canEditRun && $task->status === TaskStatus::Started,
            'runNumber' => $task->run_number,
            'startReason' => $startReason,
        ], fn (mixed $actionValue) => $actionValue !== null);

        return TaskActionsData::from($payloads);
    }
}
