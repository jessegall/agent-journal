<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Illuminate\Cache\CacheManager;

/**
 * Counts how often every slot for a transfer was freed; nobody holds the slots of an earlier round any more.
 */
final readonly class TransferRound
{
    private const string KEY = 'integrations.git.slot-round';

    public function __construct(private CacheManager $cache) {}

    /**
     * The number of the round the slots belong to now.
     */
    public function number(): int
    {
        return (int) $this->cache->get(self::KEY, 0);
    }

    /**
     * Frees every slot, as the transfers that held them ended with the web server.
     */
    public function startNext(): void
    {
        $this->cache->increment(self::KEY);
    }
}
