<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Sharing\Exceptions\SharedAddressMissing;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;

/**
 * Single-use probe challenges: the health check issues a random one, the share listener answers it once through the
 * public origin, and it expires after a minute either way.
 *
 * @deprecated
 */
final readonly class ProbeChallengeIssuer
{
    private const int SECONDS = 60;

    private Repository $cache;

    public function __construct(CacheManager $caches, #[Config('journal.sharing.rate_limit_store')] string $store)
    {
        $this->cache = $caches->store($store);
    }

    public function issue(): string
    {
        $challenge = bin2hex(random_bytes(16));
        $this->cache->put($this->key($challenge), true, self::SECONDS);

        return $challenge;
    }

    /**
     * Uses up a challenge that was issued and not confirmed yet, and gives it back.
     *
     * @throws SharedAddressMissing
     */
    public function confirm(string $challenge): string
    {
        if ($this->cache->pull($this->key($challenge)) !== true) {
            throw SharedAddressMissing::challenge();
        }

        return $challenge;
    }

    private function key(string $challenge): string
    {
        return "share-probe:{$challenge}";
    }
}
