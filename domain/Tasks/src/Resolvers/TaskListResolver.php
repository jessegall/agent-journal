<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\ProjectRowLabel;
use Domain\Tasks\Contracts\TaskLookup;
use Domain\Tasks\Data\TaskCard;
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
        private readonly TaskLookup $tasks,
        private readonly ProjectRowLabel $projects,
        private readonly TasksRequest $request,
    ) {}

    public function resolve(): TaskListView
    {
        $page = $this->tasks->list($this->request->filters()->toDomain());

        return new TaskListView(
            array_map(fn (TaskCard $card) => new TaskRow(
                $card->id,
                $card->number,
                $card->title,
                $card->status,
                $card->execution?->focusedBy->getOrElse(null),
                $this->projects->labelFor($card->owner),
            ), $page->cards),
            $page->total,
            $page->page->number,
            max(1, (int) ceil($page->total / $page->page->size)),
        );
    }
}
