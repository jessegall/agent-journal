<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use App\CommandRules\Enums\ReadView;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskResolver;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskText;
use Domain\Tasks\Values\TaskSummary;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One task of a plan read for the plan's reader: only a task the plan holds and the caller may see is found.
 */
final readonly class PlanTaskRead
{
    public function __construct(private TaskResolver $tasks, private TaskVisibility $visible) {}

    public function read(PlanTaskRequest $input): PlanTaskView
    {
        $plan = Plan::query()->findOrFail($input->planId());
        $ids = $plan->taskIds();

        $position = array_find_key(
            $this->visible->summaries($ids),
            fn (TaskSummary $summary) => $summary->number === $input->taskNumber(),
        ) ?? throw new NotFoundHttpException();

        $task = $this->tasks->details($ids[$position], ReadView::Context);

        return new PlanTaskView(
            (string) $plan->number,
            route('plans.plan', ['plan' => $plan->number, ...$input->returnQuery()], false),
            route('tasks.task', ['task' => $task->number], false),
            (string) $task->number,
            $task->title,
            $task->text instanceof TaskText ? $task->text->brief : '',
            $task->status,
        );
    }
}
