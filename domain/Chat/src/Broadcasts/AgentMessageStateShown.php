<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\AgentMessageStateData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast of what the agents in one inbox do now, so an open chat with a box of their messages changes that one
 * and asks nothing.
 */
final readonly class AgentMessageStateShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $inboxId  the inbox the agents write in
     * @param  Option<AgentMessageStateData>  $state  none while they neither work nor are done
     */
    public function __construct(public array $viewerIds, public string $inboxId, public Option $state = new None()) {}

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
        return 'AgentMessageStateShown';
    }

    /**
     * The inbox and what its agents do.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'inboxId' => $this->inboxId,
            'state' => Option::plainValueOf($this->state->map(self::plainState(...))),
        ];
    }

    /**
     * The state as the page reads it.
     *
     * @param  AgentMessageStateData  $state
     * @return array<string, mixed>
     */
    private static function plainState(AgentMessageStateData $state): array
    {
        return $state->toArray();
    }
}
