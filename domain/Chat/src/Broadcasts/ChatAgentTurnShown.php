<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\LiveValueShown;
use Domain\Chat\Data\ChatAgentTurnData;
use Override;

/**
 * Sends the turn of the chat's agent as it is now: whether it works, thinks or stops, and the action that stops it.
 */
final readonly class ChatAgentTurnShown extends LiveValueShown
{
    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  ChatAgentTurnData  $turn
     */
    public function __construct(array $viewerIds, string $subject, public ChatAgentTurnData $turn)
    {
        parent::__construct($viewerIds, $subject, $turn);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'agentTurn';
    }
}
