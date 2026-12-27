<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatAgentTurnData;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * Sends the turn of the chat's agent as it is now: whether it works, thinks or stops, and the action that stops it.
 */
final readonly class ChatAgentTurnShown implements ShouldBroadcastNow, ShouldRescue
{
    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  ChatAgentTurnData  $turn
     */
    public function __construct(public array $viewerIds, public string $subject, public ChatAgentTurnData $turn) {}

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
     * The live property value, also when no turn works on the chat.
     *
     * @return array{__inertia: array{props: array{agentTurn: array<string, mixed>}}}
     */
    public function broadcastWith(): array
    {
        return ['__inertia' => ['props' => ['agentTurn' => $this->turn->toArray()]]];
    }
}
