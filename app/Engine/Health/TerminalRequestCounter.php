<?php

declare(strict_types=1);

namespace App\Engine\Health;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

/**
 * Counts the requests of the terminals, per minute and terminal, as their quick empty answers are in no log. It costs a
 * request a few numbers in the cache, after its answer is sent.
 */
final readonly class TerminalRequestCounter
{
    /**
     * How long a minute is kept, in seconds.
     */
    private const int KEPT_SECONDS = 180;

    private const string PREFIX = 'health.terminals';

    public function __construct(private Repository $cache) {}

    /**
     * Counts a request of the agent's terminal.
     */
    public function count(string $actorId): void
    {
        $this->add('requests.'.$actorId, 1);
    }

    /**
     * Counts how long the terminal waited for an answer that has no reason to take long.
     */
    public function countTime(int $milliseconds): void
    {
        $this->add('replies', 1);
        $this->add('milliseconds', $milliseconds);
    }

    /**
     * The requests of each of the agents' terminals in the last whole minute, those without one left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, int>
     */
    public function requestsOf(array $actorIds): array
    {
        $minute = $this->lastMinute();
        $counts = [];

        foreach ($actorIds as $actorId) {
            $counts[$actorId] = (int) $this->cache->get(self::keyOf('requests.'.$actorId, $minute), 0);
        }

        return array_filter($counts);
    }

    /**
     * The seconds an answer took in the last whole minute, over all terminals together; zero without any.
     */
    public function secondsPerReply(): float
    {
        $minute = $this->lastMinute();
        $replies = (int) $this->cache->get(self::keyOf('replies', $minute), 0);

        if ($replies === 0) {
            return 0;
        }

        return (int) $this->cache->get(self::keyOf('milliseconds', $minute), 0) / $replies / 1000;
    }

    /**
     * Adds the amount to the number of this minute.
     */
    private function add(string $name, int $amount): void
    {
        $key = self::keyOf($name, CarbonImmutable::now());

        if ($this->cache->increment($key, $amount) === $amount) {
            $this->cache->put($key, $amount, self::KEPT_SECONDS);
        }
    }

    /**
     * The minute before this one, which gets no more requests.
     */
    private function lastMinute(): CarbonImmutable
    {
        return CarbonImmutable::now()->subMinute();
    }

    /**
     * Where the cache keeps the number of the minute.
     */
    private static function keyOf(string $name, CarbonImmutable $minute): string
    {
        return self::PREFIX.".{$minute->format('Hi')}.{$name}";
    }
}
