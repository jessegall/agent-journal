<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Events;

use App\Deprecated\Http\UserChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\Deprecated\Http\Events\WebEvent;

/**
 * Asks the recipients to read one live prop, by the name of the event it is read again on, or hands them its value
 * when the change carries it.
 *
 * @deprecated
 */
final readonly class LiveValueInvalidated implements ShouldBroadcast, WebEvent
{
    /**
     * @param  list<string>  $userIds
     * @param  array<string, mixed>  $payload
     */
    public function __construct(private string $eventName, private array $userIds, private array $payload = []) {}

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

    /**
     * What Inertia built for the props the change hands over by value; nothing when the page reads them again.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
