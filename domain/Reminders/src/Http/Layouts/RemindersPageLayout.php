<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Models\Reminder;
use Override;
use PhpOption\Option;

/**
 * Every reminder, newest number first: the list every reminder page shows.
 *
 * @extends ListPageLayout<Reminder>
 */
abstract class RemindersPageLayout extends ListPageLayout
{
    #[Override]
    final public function title(): string
    {
        return __('reminders.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Reminder::query()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Reminder,
            'title' => __('reminders.empty_notice.title'),
            'text' => __('reminders.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('reminders.actions.label'), 'reminders.create');

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('title', __('reminders.creation_forms.label.title'), __('reminders.creation_forms.placeholder.title')),
            CreationFieldData::text('dueAt', __('reminders.creation_forms.label.due'), __('reminders.creation_forms.placeholder.due')),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateReminderCommand::class);
        $form = CreationFormData::of('reminders.create', __('reminders.creation_forms.title'), $fields, __('reminders.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('reminders.index');
    }

    #[Override]
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/ReminderItem');
    }

    #[Override]
    final protected function wayLine(): string
    {
        return __('reminders.landing.way_line');
    }
}
