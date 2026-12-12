<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Override;

/**
 * The broadcast that records of one event group changed, such as NoteEvent, sent to one user's channel. It carries
 * no data: a page with a live prop on that group reloads the prop.
 */
final readonly class RecordsChanged implements ShouldBroadcastNow
{
    public function __construct(public string $userId, public string $group) {}

    /**
     * The channel of the user the change is sent to.
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->userId);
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
