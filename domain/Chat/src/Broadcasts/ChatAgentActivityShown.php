<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatAgentActivityData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * The broadcast to one user that an agent started something, carrying the chat page's agent activity prop itself so
 * the page shows it without a reload.
 */
final readonly class ChatAgentActivityShown implements ShouldBroadcastNow
{
    public const string PROP = 'agentActivity';

    public function __construct(public string $userId, public ChatAgentActivityData $activity) {}

    /**
     * The channel of the user the activity is sent to.
     */
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->userId);
    }

    /**
     * The event name the chat page's live prop listens for.
     */
    public function broadcastAs(): string
    {
        return 'ChatAgentActivityShown';
    }

    /**
     * The activity, delivered as the live prop's value.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return ['__inertia' => ['props' => [self::PROP => $this->activity->toArray()]]];
    }
}
