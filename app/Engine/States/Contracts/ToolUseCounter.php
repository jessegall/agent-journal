<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

/**
 * A state that counts an agent's tool uses toward a hold, keeping the count as its own value.
 */
interface ToolUseCounter
{
    /**
     * Whether the state is counting now, as it is while the agent owes it something.
     */
    public function isCounting(): bool;

    /**
     * How many tools the agent used since the state began counting.
     */
    public function countedToolUses(): int;

    /**
     * Counts one more tool use.
     */
    public function countToolUse(): void;
}
