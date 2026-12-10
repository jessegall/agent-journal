<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\RemindersDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every reminder, newest number first: the list every reminder page shows.
 *
 * @extends ListPageLayout<Reminder>
 */
abstract class RemindersPageLayout extends ListPageLayout
{
    public function __construct(protected readonly RemindersDomain $reminders) {}

    final protected function component(): string
    {
        return 'reminders/Index';
    }

    /**
     * The heading of the reminders page.
     */
    final protected function title(): string
    {
        return 'Reminders';
    }

    final protected function query(): Builder
    {
        return $this->reminders->listQuery();
    }

    /**
     * Makes the list item for a reminder.
     *
     * @param  Reminder  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('reminders.show', $record->id);
        $label = "#{$record->number} {$record->title}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Reminder);
    }

    /**
     * The notice shown while there are no reminders.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Reminder, 'No reminders yet', 'A reminder tells you what to do when its time comes.');
    }

    final protected function listHref(): string
    {
        return route('reminders.index');
    }
}
