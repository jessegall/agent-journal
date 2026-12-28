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
 * The broadcast to one member of a chat that its agent did something, with the agent's latest activities, so an open
 * page of that chat shows them without asking; a list too big to send leaves them out, and the page reads them again.
 */
final readonly class ChatAgentActivityShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * The most bytes the latest activities take in a broadcast; a broadcast service refuses bigger messages.
     */
    public const int ACTIVITIES_BYTES_LIMIT = 8_000;

    /**
     * @param  string  $userId
     * @param  string  $inboxId
     * @param  list<ChatAgentActivityData>  $activities
     */
    public function __construct(public string $userId, public string $inboxId, public array $activities) {}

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
        $activities = array_map(
            static fn (ChatAgentActivityData $activity): array => $activity->toArray(),
            $this->activities,
        );

        $fits = strlen((string) json_encode($activities)) <= self::ACTIVITIES_BYTES_LIMIT;

        if ($fits) {
            return [
                'inboxId' => $this->inboxId,
                'activities' => $activities,
            ];
        }

        return ['inboxId' => $this->inboxId];
    }
}
