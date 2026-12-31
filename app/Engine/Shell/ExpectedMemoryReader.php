<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\ExpectedMemory;
use App\Engine\Shell\Models\Process;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support;

/**
 * Reads how much memory a process will take from what the same command held before.
 */
#[Scoped]
final readonly class ExpectedMemoryReader
{
    /**
     * How many of the last runs that ended by themselves count.
     */
    private const int RUNS_LIMIT = 5;

    /**
     * From how many runs on the one that held the most is left out, so that a single heavy run does not count.
     */
    private const int OUTLIER_RUNS_MINIMUM = 3;

    /**
     * How many of the last runs are looked at to find those.
     */
    private const int READ_LIMIT = 20;

    /**
     * What it counts for above what it held before, as a share of that.
     */
    private const float MARGIN = 0.2;

    /**
     * What a process counts for: the estimate, until the same command in the same project was measured.
     *
     * @param  int  $estimate
     * @param  Option<string>  $repeatKey  none for work that is not compared with any other
     * @return ExpectedMemory
     */
    public function memoryFor(int $estimate, Option $repeatKey = new None()): ExpectedMemory
    {
        foreach ($repeatKey as $key) {
            return self::memoryFrom($this->runsOf([$key])->get($key, new Collection()), $estimate);
        }

        return new ExpectedMemory($estimate);
    }

    /**
     * What each of the processes counts for whose command was measured before, by its id; the others are left out.
     *
     * @param  Collection<int, Process>  $processes
     * @return array<string, int>
     */
    public function measuredBytesOf(Collection $processes): array
    {
        $keys = [];

        foreach ($processes as $process) {
            foreach ($process->repeat_key as $key) {
                $keys[$process->id] = $key;
            }
        }

        $runs = $this->runsOf(array_values(array_unique($keys)));
        $bytes = [];

        foreach ($processes as $process) {
            foreach (Option::fromArraysValue($keys, $process->id) as $key) {
                foreach (Option::fromValue($runs->get($key)) as $ofKey) {
                    $bytes[$process->id] = self::memoryFrom($ofKey, $process->expectedBytes())->bytes;
                }
            }
        }

        return $bytes;
    }

    /**
     * The last measured runs of each of the keys, the newest first; a key without any is left out.
     *
     * @param  list<string>  $repeatKeys
     * @return Support\Collection<string, Collection<int, Process>>
     */
    private function runsOf(array $repeatKeys): Support\Collection
    {
        /**
         * @var Collection<int, Process> $runs
         */
        $runs = new Collection();
        $keysPerQuery = intdiv(QueryLimit::RECORD_LIMIT, self::READ_LIMIT);

        foreach (array_chunk($repeatKeys, $keysPerQuery) as $keys) {
            $read = Process::query()
                ->withoutOutput()
                ->measuredRepeatsOf($keys)
                ->latest('id')
                ->groupLimit(self::READ_LIMIT, 'repeat_key')
                ->get();

            $runs = $runs->merge($read);
        }

        return $runs->groupBy(static fn (Process $run): string => $run->repeat_key->get())->toBase();
    }

    /**
     * What the runs of a command say it needs, and the estimate where they say too little.
     *
     * @param  Collection<int, Process>  $runs
     * @param  int  $estimate
     * @return ExpectedMemory
     */
    private static function memoryFrom(Collection $runs, int $estimate): ExpectedMemory
    {
        $ended = $runs->filter(static fn (Process $run): bool => $run->isEndedByItself())->take(self::RUNS_LIMIT);

        if ($ended->isEmpty()) {
            return self::largestOf($estimate, self::mostHeldIn($runs), $runs->count());
        }

        $counted = self::withoutHeaviest($ended)->merge(self::cutShortSince($ended, $runs));
        $bytes = (int) (self::mostHeldIn($counted) * (1 + self::MARGIN));

        // What was not measured of it may be the most of it.
        if ($counted->contains(static fn (Process $run): bool => $run->is_memory_incomplete)) {
            return self::largestOf($estimate, $bytes, $ended->count());
        }

        return new ExpectedMemory($bytes, $ended->count());
    }

    /**
     * The estimate, unless the runs held more than that.
     */
    private static function largestOf(int $estimate, int $heldBytes, int $runCount): ExpectedMemory
    {
        if ($heldBytes > $estimate) {
            return new ExpectedMemory($heldBytes, $runCount);
        }

        return new ExpectedMemory($estimate);
    }

    /**
     * The runs without the one that held the most; all of them while there are too few to leave one out.
     *
     * @param  Collection<int, Process>  $runs
     * @return Collection<int, Process>
     */
    private static function withoutHeaviest(Collection $runs): Collection
    {
        if ($runs->count() < self::OUTLIER_RUNS_MINIMUM) {
            return $runs;
        }

        return $runs->sortByDesc(static fn (Process $run): int => $run->memory_bytes->getOrElse(0))->skip(1);
    }

    /**
     * The runs that did not end by themselves, since the oldest of those that did: each needed at least what it held.
     *
     * @param  Collection<int, Process>  $ended
     * @param  Collection<int, Process>  $runs
     * @return Collection<int, Process>
     */
    private static function cutShortSince(Collection $ended, Collection $runs): Collection
    {
        $oldestId = $ended->min('id');

        return $runs->filter(static fn (Process $run): bool => ! $run->isEndedByItself() && $run->id > $oldestId);
    }

    /**
     * The most one of the runs held.
     *
     * @param  Collection<int, Process>  $runs
     * @return int
     */
    private static function mostHeldIn(Collection $runs): int
    {
        $held = $runs->map(static fn (Process $run): int => $run->memory_bytes->getOrElse(0));

        return (int) Option::fromValue($held->max())->getOrElse(0);
    }
}
