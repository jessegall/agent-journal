<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\UserChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/**
 * Asks the recipients to read one live prop, by the name of the event it is read again on.
 */
final readonly class LiveValueInvalidated implements ShouldBroadcast, WebEvent
{
    use DefersUntilCommit;

    /**
     * @param  list<string>  $userIds
     */
    public function __construct(private string $eventName, private array $userIds) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return array_map(fn (string $id) => new PrivateChannel(UserChannel::nameFor($id)), $this->userIds);
    }

    public function broadcastAs(): string
    {
        return $this->eventName;
    }
}
