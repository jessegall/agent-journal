<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildChanges;

use App\Agents\Models\AgentSession;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Models\SessionTurn;

/**
 * Makes a session turn through its own constructor, outside its session's relation API, as no journal code may.
 */
final readonly class TurnMadeByHand
{
    public static function in(AgentSession $session, TurnRequest $request): void
    {
        SessionTurn::create($session, $request);
    }
}
