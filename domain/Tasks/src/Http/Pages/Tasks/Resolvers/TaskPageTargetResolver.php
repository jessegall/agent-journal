<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\Contracts\ActorLabels;
use App\Agents\Enums\AccessType;
use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\Resolver;
use App\Records\Contracts\RecordHolderLabel;
use App\Shell\Enums\ReadView;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Data\TaskWaitsData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Data\TaskPageTargetData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskRunPolicy;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The task a task's page is about: its texts, holder and run, its plan, its waits both ways, the start, block and
 * cancel the caller may use, and its tabs; a task that is gone is not found.
 *
 * @extends Resolver<TaskPageTargetData>
 */
final class TaskPageTargetResolver extends Resolver
{
    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskRepository $tasks,
        private readonly RecordHolderLabel $holders,
        private readonly TaskWaitRepository $waits,
        private readonly CurrentAuthorizer $authorizer,
        private readonly ActorLabels $labels,
    ) {}

    public function resolve(): TaskPageTargetData
    {
        $taskId = $this->request->targetId();
        $routeValues = ['task' => $this->request->route('task')];
        $tabs = ChildPageTabData::tabsOf(TaskShowPageLayout::childPages(), $routeValues, $taskId);

        try {
            $details = $this->tasks->details($taskId, ReadView::Context);
        } catch (TaskMissing $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }

        $actions = $this->actionsOf($taskId);
        $planLabel = $this->holders->labelOf(new RecordIdentity(Task::linkType(), $taskId));
        $waits = $this->waitsOf($taskId);

        return TaskPageTargetData::fromDetails($details, $actions, $planLabel, $waits, $tabs);
    }

    private function waitsOf(string $taskId): TaskWaitsData
    {
        $waits = $this->waits->waitsOf($taskId);

        return TaskWaitsData::ofWaits($waits, $this->labels->labelsFor($waits->skippedBy()));
    }

    /**
     * What the caller may do with the task now: start it when the run policy lets them create a run, the task is open
     * or blocked and its waits are met; block its started run and cancel it while it has not ended when they hold the
     * run's edit; the reason when start is not offered.
     */
    private function actionsOf(string $taskId): TaskActionsData
    {
        $task = Task::findForId($taskId);

        $allowed = $this->authorizer->filterActions(
            TaskRunPolicy::class,
            $task,
            [AccessType::Create, AccessType::Edit],
        );

        $canCreate = in_array(AccessType::Create, $allowed, true);
        $canEditRun = in_array(AccessType::Edit, $allowed, true);
        $isWaiting = $this->waits->readyAmong([$task->id]) === [];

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
