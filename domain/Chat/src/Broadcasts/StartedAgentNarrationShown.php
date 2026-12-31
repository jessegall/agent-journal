<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\TalkMessageData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast of a line of narration of a child agent as its talk shows it, so an open talk adds it without asking.
 */
final readonly class StartedAgentNarrationShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    public function __construct(public string $userId, public string $agentId, public TalkMessageData $message) {}

    /**
     * The channel of the user the child agent works for.
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->userId);
    }

    /**
     * The event name an open talk listens for.
     */
    public function broadcastAs(): string
    {
        return 'StartedAgentNarrationShown';
    }

    /**
     * The child agent and the line; the agent alone when the line is too big to send.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $shown = [
            'agentId' => $this->agentId,
            'message' => $this->message->toArray(),
        ];

        if (strlen((string) json_encode($shown)) > ChatStepShown::ENTRY_BYTES_LIMIT) {
            return ['agentId' => $this->agentId];
        }

        return $shown;
    }
}
