<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\ExpectedMemory;
use App\Engine\Shell\Models\Process;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Container\Attributes\Scoped;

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
        return $repeatKey->map($this->measuredMemory(?, $estimate))->getOrElse(new ExpectedMemory($estimate));
    }

    /**
     * What the earlier runs with the key needed, and the estimate where they say too little.
     */
    private function measuredMemory(string $repeatKey, int $estimate): ExpectedMemory
    {
        $runs = Process::query()
            ->withoutOutput()
            ->measuredRepeatsOf($repeatKey)
            ->latest('id')
            ->limit(self::READ_LIMIT)
            ->get();

        $ended = $runs->filter(static fn (Process $run): bool => $run->isEndedByItself())->take(self::RUNS_LIMIT);

        if ($ended->isEmpty()) {
            return self::largestOf($estimate, self::mostHeldIn($runs), $runs->count());
        }

        $counted = $ended->merge(self::cutShortSince($ended, $runs));
        $held = (int) (self::mostHeldIn($counted) * (1 + self::MARGIN));

        // What was not measured of it may be the most of it.
        if ($counted->contains(static fn (Process $run): bool => $run->is_memory_incomplete)) {
            return self::largestOf($estimate, $held, $ended->count());
        }

        return new ExpectedMemory($held, $ended->count());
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
