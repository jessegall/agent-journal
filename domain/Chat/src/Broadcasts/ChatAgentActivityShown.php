<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatAgentActivityData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast to one member of a chat of what its agent did now, so an open page of that chat adds it without asking; one
 * too big to send is left out, and the page reads the latest again.
 */
final readonly class ChatAgentActivityShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * The most bytes an activity takes in a broadcast; a broadcast service refuses bigger messages.
     */
    public const int ACTIVITY_BYTES_LIMIT = 8_000;

    /**
     * @param  string  $userId
     * @param  string  $inboxId
     * @param  ChatAgentActivityData  $activity
     * @param  bool  $isFirst  whether a run begins with it, so those the page still shows are of an earlier one
     */
    public function __construct(
        public string $userId,
        public string $inboxId,
        public ChatAgentActivityData $activity,
        public bool $isFirst = false,
    ) {}

    /**
     * The channel of the user the change is sent to.
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->userId);
    }

    /**
     * The event name the chat page listens for.
     */
    public function broadcastAs(): string
    {
        return 'ChatAgentActivityShown';
    }

    /**
     * The chat and its agent's latest activities, left out when they are too big to send.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $activity = $this->activity->toArray();
        $fits = strlen((string) json_encode($activity)) <= self::ACTIVITY_BYTES_LIMIT;

        if ($fits) {
            return [
                'inboxId' => $this->inboxId,
                'activity' => $activity,
                'isFirst' => $this->isFirst,
            ];
        }

        return ['inboxId' => $this->inboxId];
    }
}
