<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use App\Shell\Enums\ReadView;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskText;
use Domain\Tasks\Dtos\TaskSummary;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One task of a plan read for the plan's reader: only a task the plan holds and the caller may see is found.
 */
final readonly class PlanTaskRead
{
    public function __construct(private TaskRepository $tasks, private TaskVisibility $visible) {}

    public function read(PlanTaskRequest $input): PlanTaskView
    {
        $plan = Plan::query()->findOrFail($input->planId());
        $ids = $plan->taskIds();

        $summaries = $this->visible->summaries($ids);

        $position = array_find_key(
            $summaries,
            fn (TaskSummary $summary) => $summary->number === $input->taskNumber(),
        ) ?? throw new NotFoundHttpException();

        $task = $this->tasks->details($ids[$position], ReadView::Context);

        $planUrl = route('plans.plan', ['plan' => $plan->number, ...$input->returnQuery()], false);
        $taskUrl = route('tasks.task', ['task' => $task->number], false);

        return new PlanTaskView(
            (string) $plan->number,
            $planUrl,
            $taskUrl,
            (string) $task->number,
            $task->title,
            $task->text instanceof TaskText ? $task->text->brief : '',
            $task->status,
        );
    }
}
