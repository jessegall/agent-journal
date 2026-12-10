<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Http\Events\Concerns\BroadcastsToUsers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/**
 * Asks the recipient's activity views to read again.
 *
 * @deprecated
 */
final readonly class AgentActivityChanged implements ShouldBroadcast, WebEvent
{
    use BroadcastsToUsers;

    public const string NAME = 'agent.activity-changed';

    /**
     * @param  list<string>  $userIds
     */
    public function __construct(private array $userIds) {}

    public function broadcastAs(): string
    {
        return self::NAME;
    }
}
