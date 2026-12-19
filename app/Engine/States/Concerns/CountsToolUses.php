<?php

declare(strict_types=1);

namespace App\Engine\States\Concerns;

use App\Engine\States\Contracts\ToolUseCounter;
use Override;

/**
 * Keeps the number of tool uses of a ToolUseCounter as a value of the state.
 *
 * @phpstan-require-implements ToolUseCounter
 */
trait CountsToolUses
{
    /**
     * The tools the agent used since the state began counting.
     */
    public int $toolUses = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countedToolUses(): int
    {
        return $this->toolUses;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countToolUse(): void
    {
        $this->toolUses++;
    }
}
