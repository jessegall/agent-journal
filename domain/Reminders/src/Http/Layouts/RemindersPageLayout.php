<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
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
    final protected function title(): string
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
    final protected function listHref(): string
    {
        return route('reminders.index');
    }

    #[Override]
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/ReminderItem');
    }
}
