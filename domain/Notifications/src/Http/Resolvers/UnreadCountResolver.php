<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Notifications\Models\Notification;
use Override;

/**
 * How many notifications for the signed-in actor are still unread.
 *
 * @implements PageResolver<int>
 */
final readonly class UnreadCountResolver implements PageResolver
{
    public function __construct(private CurrentActor $current) {}

    /**
     * The actor's unread notifications.
     */
    #[Override]
    public function resolve(): int
    {
        return Notification::query()->unreadFor($this->current->actor()->actorId())->count();
    }
}
