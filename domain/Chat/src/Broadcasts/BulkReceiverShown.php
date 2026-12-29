<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\BulkReceiverData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast of one receiver of a message to several agents, so an open chat adds or changes its line on the card
 * and asks nothing.
 */
final readonly class BulkReceiverShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $inboxId  the chat the card stands in
     * @param  string  $bulkId  what the messages to the agents have in common
     * @param  BulkReceiverData  $receiver
     */
    public function __construct(
        public array $viewerIds,
        public string $inboxId,
        public string $bulkId,
        public BulkReceiverData $receiver,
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
        return 'BulkReceiverShown';
    }

    /**
     * The card and the line of the receiver.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'inboxId' => $this->inboxId,
            'bulkId' => $this->bulkId,
            'receiver' => $this->receiver->toArray(),
        ];
    }
}
