<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Engine\Options\Option;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatStopData;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * Sends the chat's current Working or Stopping state, along with its stop action.
 */
final readonly class ChatAgentTurnShown implements ShouldBroadcastNow, ShouldRescue
{
    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  Option<ChatStopData>  $stop
     */
    public function __construct(public array $viewerIds, public string $subject, public Option $stop) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->viewerIds);
    }

    /**
     * The name a page showing the subject's turn listens for.
     */
    public static function nameAt(string $subject): string
    {
        return 'ChatAgentTurnShown@'.$subject;
    }

    /**
     * The broadcast name for this chat.
     */
    public function broadcastAs(): string
    {
        return self::nameAt($this->subject);
    }

    /**
     * The live property value, including null when no turn works on the chat.
     *
     * @return array{__inertia: array{props: array{agentStop: mixed}}}
     */
    public function broadcastWith(): array
    {
        return ['__inertia' => ['props' => ['agentStop' => Option::plainValueOf($this->stop)]]];
    }
}
