<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast of what a child agent does now, in the words its line shows, so an open list puts them in place without
 * asking. The step is an id that only grows, by which a late broadcast is told from the newest. An agent that thinks runs
 * nothing now, so its last command may stay in sight for a moment.
 */
final readonly class StartedAgentStepShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    public function __construct(
        public string $userId,
        public string $agentId,
        public string $step,
        public string $line,
        public bool $isThinking,
    ) {}

    /**
     * The channel of the user the child agent works for.
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->userId);
    }

    /**
     * The event name the list of child agents listens for.
     */
    public function broadcastAs(): string
    {
        return 'StartedAgentStepShown';
    }

    /**
     * The child agent, its step and the words for it.
     *
     * @return array<string, bool|string>
     */
    public function broadcastWith(): array
    {
        return [
            'agentId' => $this->agentId,
            'step' => $this->step,
            'line' => $this->line,
            'isThinking' => $this->isThinking,
        ];
    }
}
