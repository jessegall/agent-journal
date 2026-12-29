<?php

declare(strict_types=1);

namespace App\Engine\Health;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Container\Attributes\Scoped;

/**
 * Counts the requests of the terminals, per minute and terminal, as their quick empty answers are in no log. It costs a
 * request a few numbers in the cache, after its answer is sent.
 */
#[Scoped]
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
        $names = array_map(static fn (string $actorId): string => 'requests.'.$actorId, $actorIds);

        return array_filter(array_combine($actorIds, $this->lastMinuteOf($names)));
    }

    /**
     * The seconds an answer took in the last whole minute, over all terminals together; zero without any.
     */
    public function secondsPerReply(): float
    {
        [$replies, $milliseconds] = $this->lastMinuteOf(['replies', 'milliseconds']);

        if ($replies === 0) {
            return 0;
        }

        return $milliseconds / $replies / 1000;
    }

    /**
     * Adds the amount to the number of this minute.
     */
    private function add(string $name, int $amount): void
    {
        $key = self::keyOf($name, CarbonImmutable::now());

        if ($this->cache->increment($key, $amount) === $amount) {
            $this->cache->touch($key, self::KEPT_SECONDS);
        }
    }

    /**
     * The numbers of the minute before this one, which gets no more requests, in the order of the names; zero for one
     * that nothing was added to.
     *
     * @param  list<string>  $names
     * @return list<int>
     */
    private function lastMinuteOf(array $names): array
    {
        $minute = CarbonImmutable::now()->subMinute();
        $keys = array_map(self::keyOf(?, $minute), $names);
        $numbers = [];

        foreach ($this->cache->getMultiple($keys, 0) as $number) {
            $numbers[] = (int) $number;
        }

        return $numbers;
    }

    /**
     * Where the cache keeps the number of the minute.
     */
    private static function keyOf(string $name, CarbonImmutable $minute): string
    {
        return self::PREFIX.".{$minute->format('Hi')}.{$name}";
    }
}
