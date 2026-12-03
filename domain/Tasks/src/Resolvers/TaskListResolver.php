<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Http\Requests\TasksRequest;
use Domain\Tasks\Http\View\TaskListView;
use Domain\Tasks\Support\TaskListViews;

/**
 * The page of tasks the Tasks page's filters find, each with its project's label.
 *
 * @extends Resolver<TaskListView>
 */
final class TaskListResolver extends Resolver
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly TaskListViews $views,
        private readonly TasksRequest $request,
    ) {}

    public function resolve(): TaskListView
    {
        $page = $this->tasks->list($this->request->filters()->toDomain());

        return $this->views->of($page);
    }
}
