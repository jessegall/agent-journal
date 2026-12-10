<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every task, newest number first: the list every task page shows.
 *
 * @extends ListPageLayout<Task>
 */
abstract class TasksPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(TasksStore::class)]
    public TasksStore $tasks;

    /**
     * The tasks page under the Tasks domain's pages.
     */
    final public function component(): string
    {
        return 'tasks/Index';
    }

    /**
     * The heading of the tasks page.
     */
    final protected function title(): string
    {
        return 'Tasks';
    }

    final protected function query(): Builder
    {
        return $this->tasks->listQuery();
    }

    /**
     * Makes the list item for a task.
     *
     * @param  Task  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('tasks.show', $record->id);
        $label = "#{$record->number} {$record->title}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Tasks);
    }

    /**
     * The notice shown while there are no tasks.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Tasks, 'No tasks yet', 'A task is one unit of work, logged as it goes.');
    }

    final protected function listHref(): string
    {
        return route('tasks.index');
    }
}
