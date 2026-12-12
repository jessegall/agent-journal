<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Engine\Domains\ListQuery;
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
use PhpOption\Option;
use PhpOption\Some;

/**
 * Every task, newest number first: the list every task page shows.
 *
 * @extends ListPageLayout<Task>
 */
abstract class TasksPageLayout extends ListPageLayout
{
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

    final protected function query(): ListQuery
    {
        return new ListQuery(Task::query()->newestNumberFirst());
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
        return PageNoticeData::from([
            'icon' => Icon::Todos,
            'title' => 'No tasks yet',
            'text' => 'A task is one unit of work, logged as it goes.',
        ]);
    }

    /**
     * The primary action: a new task.
     */
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New task', 'tasks.create');

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new task.
     */
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::from([
                'name' => 'title',
                'label' => 'Title',
                'type' => CreationFieldType::Text,
                'placeholder' => 'What needs doing',
            ]),
            CreationFieldData::from([
                'name' => 'brief',
                'label' => 'Brief',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'What done looks like',
            ]),
        ];

        $form = CreationFormData::of('tasks.create', 'New task', $fields, 'Create task', route('tasks.store'));

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('tasks.index');
    }
}
