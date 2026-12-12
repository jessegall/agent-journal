<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Reminders\Models\Reminder;
use PhpOption\Option;

/**
 * Every reminder, newest number first: the list every reminder page shows.
 *
 * @extends ListPageLayout<Reminder>
 */
abstract class RemindersPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    final public function component(): string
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

    final protected function query(): ListQuery
    {
        return new ListQuery(Reminder::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no reminders.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Reminder,
            'title' => 'No reminders yet',
            'text' => 'A reminder tells you what to do when its time comes.',
        ]);
    }

    final protected function listHref(): string
    {
        return route('reminders.index');
    }

    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/ReminderItem');
    }
}
