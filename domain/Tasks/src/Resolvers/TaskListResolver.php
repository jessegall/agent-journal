<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\ProjectRowLabel;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Http\Requests\TasksRequest;
use Domain\Tasks\Http\View\TaskListView;
use Domain\Tasks\Http\View\TaskRow;

/**
 * The page of tasks the Tasks page's filters find, each with its project's label.
 *
 * @extends Resolver<TaskListView>
 */
final class TaskListResolver extends Resolver
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly ProjectRowLabel $projects,
        private readonly TasksRequest $request,
    ) {}

    public function resolve(): TaskListView
    {
        $page = $this->tasks->list($this->request->filters()->toDomain());

        $rows = array_map(fn (TaskCard $card) => $this->rowOf($card), $page->cards);

        $lastPage = max(1, (int) ceil($page->total / $page->page->size));

        return new TaskListView(
            $rows,
            $page->total,
            $page->page->number,
            $lastPage,
        );
    }

    private function rowOf(TaskCard $card): TaskRow
    {
        $focusedBy = $card->execution?->focusedBy->getOrElse(null);
        $projectLabel = $this->projects->labelFor($card->owner);

        return new TaskRow($card->id, $card->number, $card->title, $card->status, $focusedBy, $projectLabel);
    }
}
