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
     * The count at which the agent was last notified of the tool uses it has left; below zero before the first time.
     */
    public int $notifiedAtToolUses = -1;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countedToolUses(): int
    {
        return $this->toolUses;
    }

    /**
     * Notes that the agent is told at this count, and says whether that is the first time: tools that ran side by side end
     * one by one at the same count.
     */
    private function noteCount(): bool
    {
        $isNew = $this->notifiedAtToolUses !== $this->toolUses;

        $this->notifiedAtToolUses = $this->toolUses;

        return $isNew;
    }

    /**
     * Counts from zero again.
     */
    private function restartToolUses(): void
    {
        $this->toolUses = 0;
        $this->notifiedAtToolUses = -1;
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
