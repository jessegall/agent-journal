<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;

/**
 * A state that holds an agent which got words from outside, so nothing of its own work stands beside them.
 */
interface OutsideHold
{
    /**
     * Whether the turn that got the words still runs.
     */
    public function isInOutsideTurn(): bool;

    /**
     * Whether notices and reports stay held, in that turn and for as long after as the agent only talks.
     */
    public function keepsNews(): bool;

    /**
     * The line that says which words from outside the agent got; none while it got none.
     *
     * @return Option<string>
     */
    public function warning(): Option;
}
