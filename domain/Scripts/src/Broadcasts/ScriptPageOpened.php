<?php

declare(strict_types=1);

namespace Domain\Scripts\Broadcasts;

use App\Http\Live\ViewerChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Override;

/**
 * The broadcast to one user that a script moves the page they have open to an address.
 */
final readonly class ScriptPageOpened implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    public function __construct(public string $userId, public string $address) {}

    /**
     * The channel of the user whose page moves.
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->userId);
    }

    /**
     * The event name the front end listens for.
     */
    public function broadcastAs(): string
    {
        return 'ScriptPageOpened';
    }

    /**
     * The address the page visits.
     *
     * @return array<string, string>
     */
    public function broadcastWith(): array
    {
        return ['address' => $this->address];
    }
}
