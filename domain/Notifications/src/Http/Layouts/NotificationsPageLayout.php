<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\NotificationsStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every notification, newest number first: the list every notification page shows.
 *
 * @extends ListPageLayout<Notification>
 */
abstract class NotificationsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(NotificationsStore::class)]
    public NotificationsStore $notifications;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'notifications/Index';
    }

    /**
     * The heading of the notifications page.
     */
    final protected function title(): string
    {
        return 'Notifications';
    }

    final protected function query(): Builder
    {
        return $this->notifications->listQuery();
    }

    /**
     * Makes the list item for a notification.
     *
     * @param  Notification  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('notifications.show', $record->id);
        $label = "#{$record->number} {$record->title}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Activity);
    }

    /**
     * The notice shown while there are no notifications.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Activity, 'No notifications yet', 'A notification tells an actor what happened while they were away.');
    }

    final protected function listHref(): string
    {
        return route('notifications.index');
    }
}
