<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Shell\Enums\ReadView;
use Domain\Plans\Http\Pages\Plans\Data\PlanTaskPageTargetData;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskText;
use Domain\Tasks\Dtos\TaskSummary;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The plan's task a plan task page is about, as the plan shows it, with the ways back to the plan and on to the task.
 *
 * @extends PageDataResolver<PlanTaskPageTargetData>
 */
#[Scoped]
final class PlanTaskPageTargetResolver extends PageDataResolver
{
    public function __construct(
        private readonly PlanTaskRequest $request,
        private readonly TaskRepository $tasks,
        private readonly TaskVisibility $visible,
    ) {}

    protected function resolveValue(): PlanTaskPageTargetData
    {
        $plan = Plan::query()->findOrFail($this->request->planId());
        $ids = PhaseTaskResolver::taskIdsForPlan($plan->id)->resolve();

        $summaries = $this->visible->summaries($ids);

        $position = array_find_key(
            $summaries,
            fn (TaskSummary $summary) => $summary->number === $this->request->taskNumber(),
        ) ?? throw new NotFoundHttpException();

        $task = $this->tasks->details($ids[$position], ReadView::Context);

        $planUrl = route('plans.plan', ['plan' => $plan->number, ...$this->request->returnQuery()], false);
        $taskUrl = route('tasks.task', ['task' => $task->number], false);

        return new PlanTaskPageTargetData(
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
