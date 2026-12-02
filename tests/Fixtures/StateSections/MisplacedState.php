<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateSections;

use App\States\AgentState;
use App\Support\Decisions\Decision;
use App\Support\Inputs\SessionStarted;
use App\Support\Inputs\StopRequested;
use App\Values\AgentText;
use PhpOption\None;
use PhpOption\Option;

/**
 * A state whose own answer sits among its hooks, with its hooks against the contract's order.
 */
final class MisplacedState extends AgentState
{
    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    // ----------[ Hooks ]----------

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return None::create();
    }

    public function onStopRequested(StopRequested $input): Decision
    {
        return Decision::delegate();
    }

    public function onSessionStarted(SessionStarted $input): Decision
    {
        return Decision::delegate();
    }
}
