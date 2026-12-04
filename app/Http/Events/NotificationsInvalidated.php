<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Events\Concerns\BroadcastsToUsers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/**
 * Notifies each user's browser that its notifications changed, so it reads them again; it names nothing, no title, no
 * receipt and no count.
 */
final readonly class NotificationsInvalidated implements ShouldBroadcast, WebEvent
{
    use BroadcastsToUsers;
    use DefersUntilCommit;

    public const string NAME = 'notifications.changed';

    /**
     * @param  list<string>  $userIds
     */
    public function __construct(public array $userIds) {}

    public function broadcastAs(): string
    {
        return self::NAME;
    }

    /**
     * @return array<string, never>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
