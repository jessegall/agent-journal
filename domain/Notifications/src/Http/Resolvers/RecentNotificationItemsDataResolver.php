<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Notifications\NotificationsStore;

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

    public function __construct(private CurrentActor $current, private NotificationsStore $notifications) {}

    /**
     * The newest notifications for the actor, newest first.
     *
     * @return list<ListPageItemData>
     */
    public function resolve(): array
    {
        return $this->notifications->newestItemsFor($this->current->actor(), self::SHOWN_LIMIT);
    }
}
