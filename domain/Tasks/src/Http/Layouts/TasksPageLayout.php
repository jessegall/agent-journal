<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Http\Filters\TaskListFilter;
use Domain\Tasks\Models\Task;
use Override;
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
    #[Override]
    final public function component(): string
    {
        return 'tasks/Index';
    }

    /**
     * The heading of the tasks page.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Tasks';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Task::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no tasks.
     */
    #[Override]
    final protected function filterType(): Option
    {
        return new Some(TaskListFilter::class);
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Todos,
            'title' => 'No tasks yet',
            'text' => 'A task is a piece of work for you or an agent.',
        ]);
    }

    /**
     * The primary action: a new task.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::draft('New task', 'tasks.create');

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new task.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('title', 'Title', 'What needs doing'),
            CreationFieldData::multiline('brief', 'Brief', 'What done looks like'),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateTaskCommand::class);
        $form = CreationFormData::of('tasks.create', 'New task', $fields, 'Create task', $address);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('tasks.index');
    }
}
