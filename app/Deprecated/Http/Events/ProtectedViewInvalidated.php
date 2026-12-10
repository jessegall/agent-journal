<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Events;

use App\Deprecated\Http\Events\Concerns\BroadcastsToUsers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\Deprecated\Http\Events\WebEvent;

/**
 * Notifies each affected user's browser that something it shows may no longer be visible to them, so it drops it before
 * reading again. It names nothing.
 *
 * @deprecated
 */
final readonly class ProtectedViewInvalidated implements ShouldBroadcast, WebEvent
{
    use BroadcastsToUsers;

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
