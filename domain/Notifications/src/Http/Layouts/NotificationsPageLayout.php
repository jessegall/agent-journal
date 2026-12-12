<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Notifications\Http\Filters\NotificationListFilter;
use Domain\Notifications\Models\Notification;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Every notification, newest number first: the list every notification page shows.
 *
 * @extends ListPageLayout<Notification>
 */
abstract class NotificationsPageLayout extends ListPageLayout
{
    /**
     * The dialog of the Mark all read action.
     */
    private const string READ_ALL = 'notifications.read-all';

    /**
     * The page's Inertia component.
     */
    #[Override]
    final public function component(): string
    {
        return 'notifications/Index';
    }

    /**
     * The heading of the notifications page.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Notifications';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Notification::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no notifications.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Activity,
            'title' => 'No notifications yet',
            'text' => 'Here you read what happened while you were away.',
        ]);
    }

    #[Override]
    final protected function filterType(): Option
    {
        return new Some(NotificationListFilter::class);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $readAll = PageActionData::dialog('Mark all read', self::READ_ALL);

        return PageActionSetData::withOptions($readAll, []);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $url = route('notifications.unread.update');
        $form = CreationFormData::of(self::READ_ALL, 'Mark all read', [], 'Mark all read', $url);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('notifications.index');
    }
}
