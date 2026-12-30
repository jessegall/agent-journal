<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\SentToViewers;
use Domain\Chat\Data\StartedAgentStateData;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

/**
 * The broadcast of how one child agent does now, so an open chat that shows it changes that one and asks nothing.
 */
final readonly class ChildStateShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;
    use SentToViewers;

    /**
     * @param  list<string>  $viewerIds
     * @param  StartedAgentStateData  $state
     */
    public function __construct(public array $viewerIds, public StartedAgentStateData $state) {}

    /**
     * The event name an open chat listens for.
     */
    public function broadcastAs(): string
    {
        return 'ChildStateShown';
    }

    /**
     * How the child agent does.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return ['state' => $this->state->toArray()];
    }
}
