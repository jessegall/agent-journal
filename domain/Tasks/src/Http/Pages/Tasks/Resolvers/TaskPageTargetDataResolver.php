<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Agents\Enums\AccessType;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Contracts\RecordHolderLabel;
use App\Http\Pages\PageDataResolver;
use App\Resolvers\Actors\ActorNameResolver;
use App\Shell\Enums\ReadView;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Contracts\TaskSource;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Data\TaskDependenciesData;
use Domain\Tasks\Dtos\TaskDependencyRelationship;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Data\TaskPageTargetData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\Support\TaskDependencySource;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The task a task's page is about: its texts, holder and run, its plan, its waits both ways, the start, block and
 * cancel the caller may use, and its tabs; a task that is gone is not found.
 *
 * @extends PageDataResolver<TaskPageTargetData>
 */
#[Scoped]
final class TaskPageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChildPageRegistry $children,
        private readonly TaskRequest $request,
        private readonly TaskSource $tasks,
        private readonly RecordHolderLabel $holders,
        private readonly TaskDependencySource $waits,
        private readonly Gate $gate,
    ) {}

    protected function resolveValue(): TaskPageTargetData
    {
        $taskId = $this->request->targetId();
        $routeValues = ['task' => $this->request->route('task')];
        $tabs = $this->children->tabsOf(TaskShowPageLayout::class, $routeValues, $taskId);

        try {
            $details = $this->tasks->details($taskId, ReadView::Context);
        } catch (TaskMissing $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }

        $relationship = $this->waits->waitsOf($taskId);
        $actions = $this->actionsOf($taskId, $relationship);
        $planLabel = $this->holders->labelOf(new RecordIdentity(Task::linkType(), $taskId));
        $waits = self::waitsOf($relationship);

        return TaskPageTargetData::fromDetails($details, $actions, $planLabel, $waits, $tabs);
    }

    private static function waitsOf(TaskDependencyRelationship $waits): TaskDependenciesData
    {
        return TaskDependenciesData::ofWaits($waits, ActorNameResolver::of($waits->skippedBy())->resolve());
    }

    /**
     * What the caller may do with the task now: start it when the run policy lets them create a run, the task is open
     * or blocked and its waits are met; block its started run and cancel it while it has not ended when they hold the
     * run's edit; the reason when start is not offered.
     */
    private function actionsOf(string $taskId, TaskDependencyRelationship $waits): TaskActionsData
    {
        $task = TaskResolver::one($taskId)->resolve();

        $canCreate = $this->gate->allows(AccessType::StartRun->ability(), $task);
        $canEditRun = $this->gate->allows(AccessType::ChangeRun->ability(), $task);
        $isWaiting = $waits->unmetTaskIds() !== [];

        $offersStart = ! $task->status->hasEnded() && $task->status !== TaskStatus::Started;

        $startReason = match (true) {
            $isWaiting => "Task {$task->number} waits for other tasks to finish.",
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
