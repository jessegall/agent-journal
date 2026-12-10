<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Contracts\RecordHolderLabel;
use App\Http\Pages\PageDataResolver;
use App\Shell\Enums\ReadView;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Contracts\TaskSource;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Data\TaskHeaderData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The header of a task's page: its texts, holder and run, its plan and its tabs; a task that is gone is not found.
 *
 * @extends PageDataResolver<TaskHeaderData>
 */
#[Scoped]
final class TaskHeaderDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChildPageRegistry $children,
        private readonly TaskRequest $request,
        private readonly TaskSource $tasks,
        private readonly RecordHolderLabel $holders,
    ) {}

    protected function resolveValue(): TaskHeaderData
    {
        $taskId = $this->request->targetId();
        $routeValues = ['task' => $this->request->route('task')];
        $tabs = $this->children->tabsOf(TaskShowPageLayout::class, $routeValues, $taskId);

        try {
            $details = $this->tasks->details($taskId, ReadView::Context);
        } catch (TaskMissing $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }

        $planLabel = $this->holders->labelOf(new RecordIdentity(Task::linkType(), $taskId));

        return TaskHeaderData::fromDetails($details, $planLabel, $tabs);
    }
}
