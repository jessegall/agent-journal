<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Support;

use App\Projects\Contracts\ProjectRowLabel;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Http\View\TaskListView;
use Domain\Tasks\Http\View\TaskRow;

/**
 * A page of tasks as a list shows it: each task's row with its project's label, how many match and the last page.
 */
final readonly class TaskListViews
{
    public function __construct(private ProjectRowLabel $projects) {}

    public function of(TaskList $page): TaskListView
    {
        $rows = array_map($this->rowOf(...), $page->cards);
        $lastPage = max(1, (int) ceil($page->total / $page->page->size));

        return TaskListView::from([
            'rows' => $rows,
            'total' => $page->total,
            'page' => $page->page->number,
            'lastPage' => $lastPage,
        ]);
    }

    private function rowOf(TaskCard $card): TaskRow
    {
        $focusedBy = $card->execution?->focusedBy->getOrElse(null);
        $projectLabel = $this->projects->labelFor($card->owner);

        return new TaskRow($card->id, $card->number, $card->title, $card->status, $focusedBy, $projectLabel);
    }
}
