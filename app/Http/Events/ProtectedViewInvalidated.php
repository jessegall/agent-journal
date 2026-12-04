<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Events\Concerns\BroadcastsToUsers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/**
 * Notifies each affected user's browser that something it shows may no longer be visible to them, so it drops it before
 * reading again. It names nothing.
 */
final readonly class ProtectedViewInvalidated implements ShouldBroadcast, WebEvent
{
    use BroadcastsToUsers;
    use DefersUntilCommit;

    public const string NAME = 'view.protected-invalidated';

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
