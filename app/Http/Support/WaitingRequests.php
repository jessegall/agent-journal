<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Illuminate\Cache\Repository;
use Illuminate\Container\Attributes\Scoped;

/**
 * Lets a request wait for something outside the journal only while enough workers of the web server stay free, so pages,
 * tools and the machine that is waited for are always answered.
 */
#[Scoped]
final readonly class WaitingRequests
{
    /**
     * How many of the four workers for what agents call wait at most (.docker/app/Caddyfile).
     */
    private const int MOST = 2;

    /**
     * After how many seconds a place is free again also when its request died; longer than any request waits.
     */
    private const int SECONDS_LIMIT = 60;

    /**
     * What the places are counted under.
     */
    private const string NAME = 'requests.waiting';

    public function __construct(private Repository $cache) {}

    /**
     * What came of the waiting; none, at once, when so many wait already that this one may not.
     *
     * @template T
     *
     * @param  Closure(): T  $wait
     * @return Option<T>
     */
    public function run(Closure $wait): Option
    {
        return $this->cache->funnel(self::NAME)
            ->limit(self::MOST)
            ->releaseAfter(self::SECONDS_LIMIT)
            ->block(0)
            ->then(static fn (): Option => new Some($wait()), static fn (): Option => new None());
    }
}
