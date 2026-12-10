<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Events\Concerns;

use App\Deprecated\Http\UserChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/**
 * Sends the event to the private channel of each of its users, named by the event's userIds.
 *
 * @phpstan-require-implements ShouldBroadcast
 *
 * @deprecated
 */
trait BroadcastsToUsers
{
    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return array_map(fn (string $userId) => new PrivateChannel(UserChannel::nameFor($userId)), $this->userIds);
    }
}
