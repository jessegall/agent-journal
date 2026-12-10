<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Engine\Pages\Data\ListPageItemData;
use App\Engine\Pages\Data\PageNoticeData;
use App\Engine\Pages\Enums\Icon;
use App\Engine\Pages\ListPageLayout;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every task, newest number first: the list every task page shows.
 *
 * @extends ListPageLayout<Task>
 */
abstract class TasksPageLayout extends ListPageLayout
{
    public function __construct(protected readonly TasksDomain $tasks) {}

    final protected function component(): string
    {
        return 'tasks/Index';
    }

    final protected function title(): string
    {
        return 'Tasks';
    }

    final protected function query(): Builder
    {
        return $this->tasks->listQuery();
    }

    /**
     * @param  Task  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('tasks.show', $record->id);
        $label = "#{$record->number} {$record->title}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Tasks);
    }

    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Tasks, 'No tasks yet', 'A task is one unit of work, logged as it goes.');
    }

    final protected function listHref(): string
    {
        return route('tasks.index');
    }
}
