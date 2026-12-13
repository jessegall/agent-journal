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
     * The heading of the tasks page.
     */
    #[Override]
    final protected function title(): string
    {
        return __('tasks.title');
    }

    /**
     * {@inheritDoc}
     */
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Todos,
            'title' => __('tasks.empty_notice.title'),
            'text' => __('tasks.empty_notice.text'),
        ]);
    }

    /**
     * The primary action: a new task.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::draft(__('tasks.actions.label'), 'tasks.create');

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new task.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('title', __('tasks.creation_forms.label.title'), __('tasks.creation_forms.placeholder.what_needs_doing')),
            CreationFieldData::multiline('brief', __('tasks.creation_forms.label.brief'), __('tasks.creation_forms.placeholder.what_done_looks')),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateTaskCommand::class);
        $form = CreationFormData::of('tasks.create', __('tasks.creation_forms.title'), $fields, __('tasks.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('tasks.index');
    }
}
