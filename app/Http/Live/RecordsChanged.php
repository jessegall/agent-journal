<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast that records of one event group changed, such as NoteEvent, sent to the channels of its users without data. A
 * broadcast that cannot be sent is reported and stops no work.
 */
final readonly class RecordsChanged implements ShouldBroadcastNow, ShouldRescue
{
    /**
     * @param  list<string>  $userIds
     * @param  string  $group
     */
    public function __construct(public array $userIds, public string $group) {}

    /**
     * The channels of the users the change is sent to, in one request to the socket server.
     *
     * @return list<PrivateChannel>
     */
    #[Override]
    public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->userIds);
    }

    /**
     * The event group's name, which the live props listen for.
     */
    public function broadcastAs(): string
    {
        return $this->group;
    }

    /**
     * No data: the change is the message.
     *
     * @return array<string, never>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
