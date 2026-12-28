<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\MessageDeliveryData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast that somebody read a message of a chat, with how far it has come, so an open page changes that alone and
 * asks for nothing.
 */
final readonly class ChatDeliveryShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * @param  string  $viewerId
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  MessageDeliveryData  $delivery
     * @param  bool  $isReadByViewer  whether the viewer read it, by which a reply to them is missed no more
     */
    public function __construct(
        public string $viewerId,
        public string $inboxId,
        public string $messageId,
        public MessageDeliveryData $delivery,
        public bool $isReadByViewer,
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
     * The event name the conversation listens for.
     */
    public function broadcastAs(): string
    {
        return 'ChatDeliveryShown';
    }

    /**
     * The message and how far it has come.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'inboxId' => $this->inboxId,
            'messageId' => $this->messageId,
            'delivery' => $this->delivery->toArray(),
            'isReadByViewer' => $this->isReadByViewer,
        ];
    }
}
