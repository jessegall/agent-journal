<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Notifications\NotificationsStore;

/**
 * How many notifications for the signed-in actor are still unread.
 *
 * @implements PageResolver<int>
 */
final readonly class UnreadCountResolver implements PageResolver
{
    public function __construct(private CurrentActor $current, private NotificationsStore $notifications) {}

    /**
     * The actor's unread notifications.
     */
    public function resolve(): int
    {
        return $this->notifications->unreadCountFor($this->current->actor());
    }
}
