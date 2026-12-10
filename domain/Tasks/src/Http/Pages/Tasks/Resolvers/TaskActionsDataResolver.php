<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Commands\Support\ResolvesTaskWaits;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Requests\TaskRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the caller may do with the task now: start it when the task is open or blocked and its waits are met; block,
 * finish or cancel its run.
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
    ) {}

    protected function resolveValue(): TaskActionsData
    {
        $task = $this->visibility->visibleTask($this->request->targetId());

        $offersStart = ! $task->status->hasEnded() && $task->status !== TaskStatus::Started;

        $startReason = match (true) {
            $this->unmetPrerequisiteIdsOf($task) !== [] => "Task {$task->number} waits for other tasks to finish.",
            default => null,
        };

        $payloads = array_filter([
            'offersStart' => $offersStart,
            'canStart' => $offersStart && $startReason === null,
            'canBlock' => $task->status === TaskStatus::Started,
            'canCancel' => ! $task->status->hasEnded(),
            'canFinish' => $task->status === TaskStatus::Started,
            'runNumber' => $task->run_number,
            'startReason' => $startReason,
        ], fn (mixed $actionValue) => $actionValue !== null);

        return TaskActionsData::from($payloads);
    }
}
