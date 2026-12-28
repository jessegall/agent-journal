<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use App\Http\Screens\Data\ChildCardBadgeData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast of what the button of one card of a chat shows now, so an open chat changes that button and asks nothing.
 */
final readonly class CardBadgeShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $inboxId
     * @param  string  $card  the key of the card
     * @param  ChildCardBadgeData  $badge
     */
    public function __construct(
        public array $viewerIds,
        public string $inboxId,
        public string $card,
        public ChildCardBadgeData $badge,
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
     * The event name an open chat listens for.
     */
    public function broadcastAs(): string
    {
        return 'CardBadgeShown';
    }

    /**
     * The chat, the card and its badge.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'inboxId' => $this->inboxId,
            'card' => $this->card,
            'badge' => $this->badge->toArray(),
        ];
    }
}
