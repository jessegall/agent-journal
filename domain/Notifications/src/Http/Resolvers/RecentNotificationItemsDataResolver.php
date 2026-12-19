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
 * The signed-in actor's newest notifications, as the bell's list shows them.
 *
 * @implements PageResolver<list<ListPageItemData>>
 */
final readonly class RecentNotificationItemsDataResolver implements PageResolver
{
    /**
     * The most notifications the bell lists.
     */
    private const int SHOWN_LIMIT = 8;

    public function __construct(private CurrentActor $current) {}

    /**
     * The newest notifications for the actor, newest first.
     *
     * @return list<ListPageItemData>
     */
    #[Override]
    public function resolve(): array
    {
        $actorId = $this->current->actor()->actorId();
        $newest = Notification::query()->addressedTo($actorId)->newestNumberFirst()->limit(self::SHOWN_LIMIT)->get();

        return $newest->map(self::itemOf(...))->values()->all();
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
