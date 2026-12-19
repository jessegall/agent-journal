<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\ViewerChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast to one member of a chat that its agent did something, so an open page of that chat reads its
 * activity again; it carries no text of what was done.
 */
final readonly class ChatAgentActivityShown implements ShouldBroadcastNow, ShouldRescue
{
    public function __construct(public string $userId, public string $inboxId) {}

    /**
     * The channel of the user the change is sent to.
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->userId);
    }

    /**
     * The event name the chat page's live prop listens for.
     */
    public function broadcastAs(): string
    {
        return 'ChatAgentActivityShown';
    }

    /**
     * No data: the page reads the activity of its own chat again.
     *
     * @return array<string, never>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
