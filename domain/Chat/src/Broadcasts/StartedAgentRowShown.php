<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Data\PanelItemData;
use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\SentToViewers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

/**
 * The broadcast of one child agent as its row in the list of a chat, so an open list changes that row and asks nothing.
 */
final readonly class StartedAgentRowShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;
    use SentToViewers;

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $inboxId  the chat whose list holds the row
     * @param  PanelItemData  $item
     */
    public function __construct(public array $viewerIds, public string $inboxId, public PanelItemData $item) {}

    /**
     * The event name an open list listens for.
     */
    public function broadcastAs(): string
    {
        return 'StartedAgentRowShown';
    }

    /**
     * The chat and the row.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'inboxId' => $this->inboxId,
            'item' => $this->item->toArray(),
        ];
    }
}
