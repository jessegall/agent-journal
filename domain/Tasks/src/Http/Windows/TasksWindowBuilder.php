<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Windows;

use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextWindowBuilder;
use App\Web\Creation\SurfaceContext;
use App\Web\Creation\SurfaceAttributeMap;
use Domain\Tasks\Contracts\TaskResolver;
use Domain\Tasks\Data\TasksPaneData;
use Domain\Tasks\Enums\TaskHolderFilter;
use Domain\Tasks\Http\Requests\TasksRequest;
use Illuminate\Http\Request;

final readonly class TasksWindowBuilder implements ContextWindowBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private SurfaceAttributeMap $policies,
        private TaskResolver $tasks,
    ) {}

    public function build(SurfaceContext $context): TasksWindow
    {
        $props = $this->pane($context->visit());

        return TasksWindow::from([
            'key' => $context->window?->name() ?? 'tasks-taskswindow',
            'props' => $props,
        ]);
    }

    private function pane(Request $visit): TasksPaneData
    {
        $filters = $this->requests->forVisit(TasksRequest::class, $visit)->filters();
        $policy = $this->policies->forType(TasksPaneData::class);
        $items = $this->tasks->preview($filters->toDomain(), $policy->limitFor('items'));

        $query = array_filter($filters->toArray(), fn (mixed $value) => $value !== null && $value !== 1);

        if ($filters->holder === TaskHolderFilter::Any) {
            unset($query['holder']);
        }

        return TasksPaneData::build()->items($items)->fullUrl(route('tasks.list', $query, false))->finish();
    }
}
