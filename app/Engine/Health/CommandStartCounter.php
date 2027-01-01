<?php

declare(strict_types=1);

namespace App\Engine\Health;

use App\Engine\Health\Dto\CollectedStarts;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Health\Dto\CommandStartCount;
use App\Engine\Health\Dto\CountedStart;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Counts the commands each agent starts, per ten seconds, in the cache alone. Every step is one atomic operation of the
 * cache, so it needs no lock, and a start reported twice counts once.
 */
#[Scoped]
final readonly class CommandStartCounter
{
    /**
     * The seconds one count covers.
     */
    public const int INTERVAL_SECONDS = 10;

    /**
     * How many counts are kept, eight minutes of them.
     */
    public const int INTERVALS_KEPT = 48;

    /**
     * How long anything is kept, in seconds: the eight minutes and one more.
     */
    private const int KEPT_SECONDS = 540;

    /**
     * How long the place of an agent or a command is known, in seconds.
     */
    private const int PLACE_SECONDS = 86400;

    private const string PREFIX = 'health.starts.';

    public function __construct(private Repository $cache) {}

    /**
     * Keeps where the commands of the agent run.
     */
    public function keepActorPlace(string $actorId, CommandPlace $place): void
    {
        $this->cache->put(self::actorPlaceKey($actorId), $place->word(), self::PLACE_SECONDS);
    }

    /**
     * Keeps where one command runs, when that is not where its agent's commands run.
     */
    public function keepCommandPlace(string $segmentId, CommandPlace $place): void
    {
        $this->cache->put(self::segmentPlaceKey($segmentId), $place->word(), self::PLACE_SECONDS);
    }

    /**
     * Counts each start that was not counted yet and is not older than what is kept.
     *
     * @param  list<CountedStart>  $starts
     */
    public function count(array $starts): void
    {
        $oldest = self::intervalNow() - self::INTERVALS_KEPT;
        $fresh = [];

        foreach ($starts as $start) {
            $isKept = self::intervalOf($start->at) > $oldest;

            if ($isKept && $this->cache->add(self::seenKey($start), 1, self::KEPT_SECONDS)) {
                $fresh[] = $start;
            }
        }

        foreach ($this->groupsOf($fresh) as [$actorId, $word, $interval, $starts]) {
            $this->addTo([$actorId, $word, $interval], $starts);
        }
    }

    /**
     * Notes that rows show starts now, so a new minute changes what they show.
     */
    public function keepShownRows(): void
    {
        $this->cache->put(self::PREFIX.'shown', true, self::KEPT_SECONDS);
    }

    /**
     * Whether any row was written lately.
     */
    public function hasShownRows(): bool
    {
        return $this->cache->has(self::PREFIX.'shown');
    }

    /**
     * The counts that changed in the ten seconds that are over and not collected yet.
     */
    public function collect(): CollectedStarts
    {
        $until = self::intervalNow();
        $from = max($this->collectedUntil()->getOrElse(0), $until - self::INTERVALS_KEPT);
        $buckets = $from < $until ? range($from, $until - 1) : [];
        $lengths = $this->read(array_map(self::logKey(...), $buckets));

        $slots = [];

        foreach ($buckets as $bucket) {
            $length = (int) $lengths[self::logKey($bucket)];

            for ($slot = 1; $slot <= $length; $slot++) {
                $slots[] = self::logKey($bucket).'.'.$slot;
            }
        }

        $listed = [];

        foreach ($this->read($slots) as $entry) {
            if ($entry !== 0) {
                $listed[self::countKey($entry)] = $entry;
            }
        }

        $numbers = $this->read(array_keys($listed));
        $counts = [];

        foreach ($listed as $key => [$actorId, $word, $interval]) {
            $place = CommandPlace::ofWord($word);

            $counts[] = new CommandStartCount($actorId, $place, $interval, (int) $numbers[$key]);
        }

        return new CollectedStarts($counts, $until);
    }

    /**
     * Notes that everything before these ten seconds is collected.
     */
    public function markCollected(int $until): void
    {
        $this->cache->put(self::PREFIX.'collected', $until, self::KEPT_SECONDS);
    }

    /**
     * The first ten seconds that are not collected yet; none when nothing collected lately.
     *
     * @return Option<int>
     */
    public function collectedUntil(): Option
    {
        return Option::fromValue($this->cache->get(self::PREFIX.'collected'))->map(intval(...));
    }

    /**
     * The starts counted together: the agent, the place, the ten seconds and how many.
     *
     * @param  list<CountedStart>  $starts
     * @return list<array{string, string, int, int}>
     */
    private function groupsOf(array $starts): array
    {
        $places = $this->placesOf($starts);
        $groups = [];

        foreach ($starts as $start) {
            $word = $places[$start->segmentId];
            $interval = self::intervalOf($start->at);
            $key = "{$start->actorId}.{$word}.{$interval}";

            $groups[$key] ??= [$start->actorId, $word, $interval, 0];
            $groups[$key][3]++;
        }

        return array_values($groups);
    }

    /**
     * The word of the place of each start, by its segment: that of the command itself, else that of its agent.
     *
     * @param  list<CountedStart>  $starts
     * @return array<string, string>
     */
    private function placesOf(array $starts): array
    {
        $keys = [];

        foreach ($starts as $start) {
            $keys[] = self::segmentPlaceKey($start->segmentId);
            $keys[] = self::actorPlaceKey($start->actorId);
        }

        $kept = $this->read($keys);
        $unknown = new CommandPlace()->word();
        $places = [];

        foreach ($starts as $start) {
            $own = $kept[self::segmentPlaceKey($start->segmentId)];
            $agents = $kept[self::actorPlaceKey($start->actorId)];
            $word = $own === 0 ? $agents : $own;

            $places[$start->segmentId] = $word === 0 ? $unknown : (string) $word;
        }

        return $places;
    }

    /**
     * Adds the starts to their count, and lists the count in the ten seconds of now as one that changed.
     *
     * @param  array{string, string, int}  $group  the agent, the place and the ten seconds
     * @param  int  $starts
     */
    private function addTo(array $group, int $starts): void
    {
        $key = self::countKey($group);

        if ($this->cache->increment($key, $starts) === $starts) {
            $this->cache->touch($key, self::KEPT_SECONDS);
        }

        $bucket = self::intervalNow();

        if (! $this->cache->add("{$key}.listed.{$bucket}", 1, self::KEPT_SECONDS)) {
            return;
        }

        $log = self::logKey($bucket);
        $slot = (int) $this->cache->increment($log);

        if ($slot === 1) {
            $this->cache->touch($log, self::KEPT_SECONDS);
        }

        $this->cache->put("{$log}.{$slot}", $group, self::KEPT_SECONDS);
    }

    /**
     * The values of the keys, read at once; zero for one that holds nothing.
     *
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function read(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        return [...$this->cache->getMultiple($keys, 0)];
    }

    /**
     * The ten seconds of now.
     *
     * @return int
     */
    private static function intervalNow(): int
    {
        return self::intervalOf(CarbonImmutable::now()->getTimestamp());
    }

    /**
     * The ten seconds a moment falls in.
     *
     * @param  float  $at
     * @return int
     */
    private static function intervalOf(float $at): int
    {
        return intdiv((int) $at, self::INTERVAL_SECONDS);
    }

    /**
     * The key that marks a start as counted.
     *
     * @param  CountedStart  $start
     * @return string
     */
    private static function seenKey(CountedStart $start): string
    {
        return self::PREFIX."seen.{$start->segmentId}.{$start->execution}";
    }

    /**
     * The key of one count.
     *
     * @param  array{string, string, int}  $group
     * @return string
     */
    private static function countKey(array $group): string
    {
        return self::PREFIX.'count.'.implode('.', $group);
    }

    /**
     * The key of the list of counts that changed in the ten seconds.
     *
     * @param  int  $bucket
     * @return string
     */
    private static function logKey(int $bucket): string
    {
        return self::PREFIX."log.{$bucket}";
    }

    /**
     * The key of the place of an agent's commands.
     *
     * @param  string  $actorId
     * @return string
     */
    private static function actorPlaceKey(string $actorId): string
    {
        return self::PREFIX."place.actor.{$actorId}";
    }

    /**
     * The key of the place of one command.
     *
     * @param  string  $segmentId
     * @return string
     */
    private static function segmentPlaceKey(string $segmentId): string
    {
        return self::PREFIX."place.segment.{$segmentId}";
    }
}
