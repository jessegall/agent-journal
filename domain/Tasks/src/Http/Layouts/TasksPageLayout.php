<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Tasks\Http\Filters\TaskListFilter;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksStore;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;
use PhpOption\Some;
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
     * The notice shown while there are no tasks.
     */
    final protected function filterType(): Option
    {
        return new Some(TaskListFilter::class);
    }

    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Tasks, 'No tasks yet', 'A task is one unit of work, logged as it goes.');
    }

    /**
     * The primary action: a new task.
     */
    final protected function actions(): PageActionSetData
    {
        $create = PageActionData::dialog('New task', 'tasks.create');

        return new PageActionSetData($create, [], [], '');
    }

    /**
     * The dialog of a new task.
     */
    final protected function creationForms(): array
    {
        $fields = [
            new CreationFieldData('title', 'Title', CreationFieldType::Text, 'What needs doing'),
            new CreationFieldData('brief', 'Brief', CreationFieldType::Multiline, 'What done looks like'),
        ];

        $form = CreationFormData::of('tasks.create', 'New task', $fields, 'Create task', route('tasks.store'));

        return [$form];
    }

    final protected function listHref(): string
    {
        return route('tasks.index');
    }
}
