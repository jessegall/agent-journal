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
 * Notifies the viewer's page that waits for a chat in a project of where that chat is.
 */
final readonly class WaitingPageChatShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    public function __construct(public string $actorId, public string $projectId, public string $href) {}

    /**
     * The channel of the viewer.
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->actorId);
    }

    /**
     * The event name a waiting page listens for.
     */
    public function broadcastAs(): string
    {
        return 'WaitingPageChatShown';
    }

    /**
     * The project waited for and the address of its chat.
     *
     * @return array{project: string, href: string}
     */
    public function broadcastWith(): array
    {
        return [
            'project' => $this->projectId,
            'href' => $this->href,
        ];
    }
}
