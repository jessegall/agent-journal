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
     * The count at which the agent was last told how many tool uses it has left; below zero before the first time.
     */
    public int $toldAtToolUses = -1;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countedToolUses(): int
    {
        return $this->toolUses;
    }

    /**
     * Whether the agent was not told of this count yet, which it is from now on: tools that ran side by side end one by
     * one at the same count.
     */
    private function tellsNewCount(): bool
    {
        $isNew = $this->toldAtToolUses !== $this->toolUses;

        $this->toldAtToolUses = $this->toolUses;

        return $isNew;
    }

    /**
     * Counts from zero again.
     */
    private function restartToolUses(): void
    {
        $this->toolUses = 0;
        $this->toldAtToolUses = -1;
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
