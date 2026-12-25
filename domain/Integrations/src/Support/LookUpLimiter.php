<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\RateLimiter;

/**
 * Lets a user look up one repository at a time while a page waits for it, and only so many in a minute, so a slow server
 * never holds more than one request of the journal for them.
 */
final readonly class LookUpLimiter
{
    /**
     * How many look-ups a user has in a minute.
     */
    private const int LIMIT = 20;

    private const int MINUTE = 60;

    /**
     * How long a look-up that was cut off keeps the next one waiting, in seconds.
     */
    private const int SECONDS = 30;

    public function __construct(private CacheManager $cache, private RateLimiter $limiter) {}

    /**
     * What the look-up gives; none while another one of the user goes on, or after too many in a minute.
     *
     * @template TFound
     *
     * @param  string  $userId
     * @param  Closure(): TFound  $lookUp
     * @return Option<TFound>
     */
    public function during(string $userId, Closure $lookUp): Option
    {
        $key = "integrations.look-up.{$userId}";
        $lock = $this->cache->lock($key, self::SECONDS);

        if ($this->limiter->tooManyAttempts($key, self::LIMIT) || $lock->get() !== true) {
            return new None();
        }

        $this->limiter->hit($key, self::MINUTE);

        try {
            return new Some($lookUp());
        } finally {
            $lock->release();
        }
    }
}
