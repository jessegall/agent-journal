<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Enums\ToolCardOutcome;
use Illuminate\Contracts\Cache\Repository;

/**
 * Counts how the cards did at the tools of all agents.
 */
final readonly class ToolCardCounter
{
    /**
     * The start of the key of each count.
     */
    private const string KEY = 'tool-cards:';

    public function __construct(private Repository $cache) {}

    /**
     * Counts one tool, which is kept until the cache is emptied.
     */
    public function count(ToolCardOutcome $outcome): void
    {
        $this->cache->increment(self::KEY.$outcome->value);
    }

    /**
     * How many tools ended this way since the counting began.
     */
    public function countOf(ToolCardOutcome $outcome): int
    {
        return (int) $this->cache->get(self::KEY.$outcome->value, 0);
    }
}
