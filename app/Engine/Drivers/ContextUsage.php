<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

/**
 * How many tokens the context of a driver holds, and at how many it is full.
 */
final readonly class ContextUsage
{
    public function __construct(
        public int $tokens,
        public int $window,
    ) {}

    /**
     * The usage of a context that is compacted at this many tokens, when that comes before its window is full; 0 leaves
     * the window as it is.
     */
    public function compactedAt(int $tokens): self
    {
        if ($tokens === 0 || $tokens >= $this->window) {
            return $this;
        }

        return new self($this->tokens, $tokens);
    }

    /**
     * How full the context is, in whole percents.
     */
    public function percent(): int
    {
        return intdiv($this->tokens * 100, $this->window);
    }
}
