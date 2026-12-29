<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatTabStandingData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast that a chat stands differently, as its agent went to work or is done, so its open tab changes and asks for
 * nothing.
 */
final readonly class ChatTabStandingShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $inboxId
     * @param  ChatTabStandingData  $standing
     */
    public function __construct(
        public array $viewerIds,
        public string $inboxId,
        public ChatTabStandingData $standing,
    ) {}

    /**
     * The channel of each viewer.
     *
     * @return list<PrivateChannel>
     */
    #[Override]
    public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->viewerIds);
    }

    /**
     * The event name the tabs listen for.
     */
    public function broadcastAs(): string
    {
        return 'ChatTabStandingShown';
    }

    /**
     * The chat and how it stands.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'inboxId' => $this->inboxId,
            'standing' => $this->standing->toArray(),
        ];
    }
}
