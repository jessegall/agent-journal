<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\ListPageItemData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Notifications\Models\Notification;
use Override;

/**
 * The signed-in actor's newest and unread notifications, as the bell's list shows and counts them.
 *
 * @implements PageResolver<list<ListPageItemData>>
 */
final readonly class RecentNotificationItemsDataResolver implements PageResolver
{
    /**
     * The most of the newest notifications the bell lists, read or not.
     */
    private const int NEWEST_LIMIT = 8;

    /**
     * The most unread notifications the bell lists and counts; its badge shows no more than this.
     */
    private const int UNREAD_LIMIT = 100;

    public function __construct(private CurrentActor $current) {}

    /**
     * The newest notifications for the actor and every unread one, newest first.
     *
     * @return list<ListPageItemData>
     */
    #[Override]
    public function resolve(): array
    {
        $actorId = $this->current->actor()->actorId();
        $newest = Notification::query()->addressedTo($actorId)->newestNumberFirst()->limit(self::NEWEST_LIMIT)->get();
        $unread = Notification::query()->unreadFor($actorId)->newestNumberFirst()->limit(self::UNREAD_LIMIT)->get();

        return $newest->merge($unread)->sortByDesc('number')->map(self::itemOf(...))->values()->all();
    }

    /**
     * The notification as an item of the list, with the mark of its menu.
     */
    private static function itemOf(Notification $notification): ListPageItemData
    {
        $item = $notification->toListItem();

        return RecordMenu::referenceOf($notification)->map($item->withContextMenu(...))->getOrElse($item);
    }
}
