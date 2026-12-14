<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatAgentActivityData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Override;

/**
 * The broadcast to one user that an agent started a command, carrying the chat page's agent activity prop itself, the
 * agent's latest commands, so the page shows them without a reload.
 */
final readonly class ChatAgentActivityShown implements ShouldBroadcastNow
{
    public const string PAGE_FIELD = 'agentActivity';

    /**
     * @param  string  $userId
     * @param  list<ChatAgentActivityData>  $recent
     */
    public function __construct(public string $userId, public array $recent) {}

    /**
     * The channel of the user the activity is sent to.
     */
    #[Override]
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
     * The latest commands, delivered as the live prop's value.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $recent = array_map(self::arrayOf(...), $this->recent);

        return [
            '__inertia' => [
                'props' => [
                    self::PAGE_FIELD => $recent,
                ],
            ],
        ];
    }

    /**
     * One command as the page reads it.
     *
     * @param  ChatAgentActivityData  $activity
     * @return array<string, mixed>
     */
    private static function arrayOf(ChatAgentActivityData $activity): array
    {
        return $activity->toArray();
    }
}
