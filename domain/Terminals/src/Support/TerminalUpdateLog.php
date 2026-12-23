<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Cache\CacheManager;

/**
 * Keeps which runs have a terminal that works with other files than the journal has now, for as long as it gives signs.
 */
final readonly class TerminalUpdateLog
{
    public function __construct(private CacheManager $cache, private TerminalBundle $bundle) {}

    /**
     * Notes the digest of the files the terminal of the run works with.
     */
    public function note(string $runId, string $digest): void
    {
        $needsUpdate = $digest !== $this->bundle->digest();

        $this->cache->put(self::keyOf($runId), $needsUpdate, now()->addMinutes(TerminalChat::QUIET_MINUTES));
    }

    /**
     * Whether the terminal of the run works with other files than the journal has.
     */
    public function needsUpdate(string $runId): bool
    {
        return $this->cache->get(self::keyOf($runId), false);
    }

    /**
     * The cache key of the run's terminal.
     */
    private static function keyOf(string $runId): string
    {
        return "terminal-needs-update:{$runId}";
    }
}
