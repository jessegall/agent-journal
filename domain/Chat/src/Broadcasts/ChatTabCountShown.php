<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast that a user has more or fewer unread messages in a chat, so its open tab changes and asks for nothing.
 */
final readonly class ChatTabCountShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    public function __construct(
        public string $viewerId,
        public string $inboxId,
        public int $count,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->viewerId);
    }

    /**
     * The event name the tabs listen for.
     */
    public function broadcastAs(): string
    {
        return 'ChatTabCountShown';
    }

    /**
     * The chat and how many of its messages the user has not read.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'inboxId' => $this->inboxId,
            'count' => $this->count,
        ];
    }
}
