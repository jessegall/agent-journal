<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Models\Reminder;
use Override;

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
    final protected function query(): ListSource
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
        $primary = PageActionData::dialog(
            __('reminders.actions.label'),
            DialogReferenceData::to(CreateReminderCommand::class),
        );

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text(
                'title',
                __('reminders.creation_forms.label.title'),
                __('reminders.creation_forms.placeholder.title'),
            ),
            CreationFieldData::time('dueAt', __('reminders.creation_forms.label.due')),
        ];

        $title = __('reminders.creation_forms.title');
        $submit = __('reminders.creation_forms.submit');

        return [CreationFormData::forCommand(CreateReminderCommand::class, $title, $fields, $submit)];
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
