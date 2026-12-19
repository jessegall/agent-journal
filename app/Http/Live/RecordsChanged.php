<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast that records of one event group changed, such as NoteEvent, sent to one user's channel without data. A
 * broadcast that cannot be sent is reported and stops no work.
 */
final readonly class RecordsChanged implements ShouldBroadcastNow, ShouldRescue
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
