<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Support;

use App\Http\ListPage\ProjectItemLabel;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Http\View\TaskItem;
use Domain\Tasks\Http\View\TaskListView;

/**
 * A page of tasks as a list shows it: each task's row with its project's label, how many match and the last page.
 *
 * @deprecated
 */
final readonly class TaskListPage
{
    public function __construct(private ProjectItemLabel $projects) {}

    public function of(TaskList $page): TaskListView
    {
        $items = array_map($this->itemOf(...), $page->cards);
        $lastPage = max(1, (int) ceil($page->total / $page->page->size));

        return TaskListView::from([
            'items' => $items,
            'total' => $page->total,
            'page' => $page->page->number,
            'lastPage' => $lastPage,
        ]);
    }

    private function itemOf(TaskCard $card): TaskItem
    {
        $focusedBy = $card->execution?->focusedBy->getOrElse(null);
        $projectLabel = $this->projects->labelFor($card->owner);

        return new TaskItem($card->id, $card->number, $card->title, $card->status, $focusedBy, $projectLabel);
    }
}
