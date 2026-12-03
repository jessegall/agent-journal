<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\UserChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/**
 * Asks the recipient's activity views to read again.
 */
final readonly class AgentActivityChanged implements ShouldBroadcast, WebEvent
{
    use DefersUntilCommit;

    public const string NAME = 'agent.activity-changed';

    /**
     * @param  list<string>  $userIds
     */
    public function __construct(private array $userIds) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return array_map(fn (string $userId) => new PrivateChannel(UserChannel::nameFor($userId)), $this->userIds);
    }

    public function broadcastAs(): string
    {
        return self::NAME;
    }
}
