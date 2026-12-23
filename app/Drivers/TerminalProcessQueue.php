<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\TerminalProcessStartData;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Engine\Options\Option;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\Facades\Date;
use Override;

/**
 * Keeps in the cache the process starts and stops that wait for the waiter beside an agent's terminal, and what each
 * process printed as the waiter reported it.
 */
final readonly class TerminalProcessQueue implements Contracts\TerminalProcessQueue
{
    /**
     * How long waiting work and reported output are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * How long one change waits for the lock, in seconds.
     */
    private const int LOCK_SECONDS_LIMIT = 5;

    /**
     * How long a piece of work lent to the waiter waits for the terminal to show it has it before it goes again.
     */
    private const int LENT_SECONDS_LIMIT = 20;

    /**
     * The most times one piece of work goes to the waiter; a start that never arrives is then left to the lost process
     * check.
     */
    private const int SENDS_LIMIT = 3;

    public function __construct(private CacheManager $cache) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasWork(string $actorId): bool
    {
        return $this->cache->has($this->workKey($actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addStart(string $actorId, TerminalProcessStartData $start): void
    {
        $this->add($actorId, TerminalProcessWorkData::ofStart($start));
    }

    /**
     * Adds a stop of the process for the agent's waiter.
     */
    public function addStop(string $actorId, string $processId): void
    {
        $this->add($actorId, TerminalProcessWorkData::ofStop($processId));
    }

    /**
     * Adds the end of parts of a shell line for the agent's waiter.
     *
     * @param  string  $actorId
     * @param  list<string>  $segmentIds
     */
    public function addSegmentStops(string $actorId, array $segmentIds): void
    {
        $this->add($actorId, TerminalProcessWorkData::ofSegmentStops($segmentIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function take(string $actorId, array $liveIds, array $startedIds): TerminalProcessWorkData
    {
        // Most polls find nothing: they read one key and take no lock.
        if (! $this->hasWork($actorId)) {
            return TerminalProcessWorkData::from([
                'starts' => [],
                'stops' => [],
            ]);
        }

        return $this->cache->lock($this->workKey($actorId).':lock', self::LOCK_SECONDS_LIMIT)->block(
            self::LOCK_SECONDS_LIMIT,
            fn (): TerminalProcessWorkData => $this->lend($actorId, $liveIds, $startedIds),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingStartsOf(string $actorId): array
    {
        return array_map(
            static fn (TerminalProcessStartData $start): string => $start->process,
            $this->workOf($actorId)->starts,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepOutput(string $processId, string $output): void
    {
        $key = $this->outputKey($processId);
        $isPrinted = Option::fromValue($output)->isDefined();

        // The waiter sends the output only when it grew, and once more at the end.
        if ($isPrinted && $output !== $this->cache->get($key)) {
            $this->cache->put("{$key}:at", now()->getTimestamp(), self::KEPT_SECONDS_LIMIT);
        }

        $this->cache->put($key, $output, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * When the output of the process last grew, as a Unix timestamp; none while it printed nothing.
     *
     * @param  string  $processId
     * @return Option<int>
     */
    public function lastPrintedAt(string $processId): Option
    {
        // Redis gives a number back as text.
        return Option::fromValue($this->cache->get($this->outputKey($processId).':at'))->map(intval(...));
    }

    /**
     * The end of what the process printed as its waiter last reported it; none before the first report, and while it
     * printed nothing.
     *
     * @param  string  $processId
     * @return Option<string>
     */
    public function outputOf(string $processId): Option
    {
        return Option::fromValue($this->cache->get($this->outputKey($processId)))
            ->map(EscapeRemover::plainTextOf(...));
    }

    /**
     * Adds the work after the agent's waiting work, under its lock.
     */
    private function add(string $actorId, TerminalProcessWorkData $added): void
    {
        $lock = $this->cache->lock($this->workKey($actorId).':lock', self::LOCK_SECONDS_LIMIT);

        $lock->block(self::LOCK_SECONDS_LIMIT, fn () => $this->append($actorId, $added));
    }

    /**
     * Writes the agent's waiting work followed by the added work.
     */
    private function append(string $actorId, TerminalProcessWorkData $added): void
    {
        $work = $this->workOf($actorId)->followedBy($added);

        $this->cache->put($this->workKey($actorId), $work->toArray(), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Keeps the work the terminal does not have yet, and lends the waiter what of it is due. The parts of shell lines
     * go once: the journal sees by itself whether they ended.
     *
     * @param  string  $actorId
     * @param  list<string>  $liveIds
     * @param  list<string>  $startedIds
     * @return TerminalProcessWorkData
     */
    private function lend(string $actorId, array $liveIds, array $startedIds): TerminalProcessWorkData
    {
        $work = $this->workOf($actorId);
        $lent = $this->cache->get($this->lentKey($actorId), []);
        $arrived = [...$liveIds, ...$startedIds];

        $starts = array_values(array_filter(
            $work->starts,
            fn (TerminalProcessStartData $start): bool => ! in_array($start->process, $arrived, true)
                && $this->isStillSent($lent["start:{$start->process}"] ?? null),
        ));

        $stops = array_values(array_filter(
            $work->stops,
            fn (string $processId): bool => (! isset($lent["stop:{$processId}"]) || in_array($processId, $liveIds, true))
                && $this->isStillSent($lent["stop:{$processId}"] ?? null),
        ));

        $due = TerminalProcessWorkData::from([
            'starts' => array_values(array_filter($starts, fn (TerminalProcessStartData $start): bool => $this->isDue($lent["start:{$start->process}"] ?? null))),
            'stops' => array_values(array_filter($stops, fn (string $processId): bool => $this->isDue($lent["stop:{$processId}"] ?? null))),
            'segments' => $work->segments,
        ]);

        $kept = TerminalProcessWorkData::from([
            'starts' => $starts,
            'stops' => $stops,
        ]);

        $this->keep($actorId, $kept, $this->lentAfter($lent, $starts, $stops, $due));

        return $due;
    }

    /**
     * Whether a piece of work lent as given may go to the waiter again, now or later.
     *
     * @param  array{at: int, times: int}|null  $lent
     * @return bool
     */
    private function isStillSent(array|null $lent): bool
    {
        return $lent === null || $lent['times'] < self::SENDS_LIMIT || ! $this->isDue($lent);
    }

    /**
     * Whether a piece of work lent as given goes to the waiter now: never lent, or lent too long ago.
     *
     * @param  array{at: int, times: int}|null  $lent
     * @return bool
     */
    private function isDue(array|null $lent): bool
    {
        return $lent === null || Date::now()->getTimestamp() - $lent['at'] >= self::LENT_SECONDS_LIMIT;
    }

    /**
     * When each kept piece of work was lent last and how often, with the pieces lent now counted.
     *
     * @param  array<string, array{at: int, times: int}>  $lent
     * @param  list<TerminalProcessStartData>  $starts
     * @param  list<string>  $stops
     * @param  TerminalProcessWorkData  $due
     * @return array<string, array{at: int, times: int}>
     */
    private function lentAfter(array $lent, array $starts, array $stops, TerminalProcessWorkData $due): array
    {
        $keys = [
            ...array_map(static fn (TerminalProcessStartData $start): string => "start:{$start->process}", $starts),
            ...array_map(static fn (string $processId): string => "stop:{$processId}", $stops),
        ];

        $dueKeys = [
            ...array_map(static fn (TerminalProcessStartData $start): string => "start:{$start->process}", $due->starts),
            ...array_map(static fn (string $processId): string => "stop:{$processId}", $due->stops),
        ];

        $kept = array_intersect_key($lent, array_flip($keys));

        foreach ($dueKeys as $key) {
            $kept[$key] = [
                'at' => Date::now()->getTimestamp(),
                'times' => ($kept[$key]['times'] ?? 0) + 1,
            ];
        }

        return $kept;
    }

    /**
     * Stores the work still waiting and when each piece was lent; with none left, the agent has no work.
     *
     * @param  string  $actorId
     * @param  TerminalProcessWorkData  $work
     * @param  array<string, array{at: int, times: int}>  $lent
     */
    private function keep(string $actorId, TerminalProcessWorkData $work, array $lent): void
    {
        if ($work->isEmpty()) {
            $this->cache->forget($this->workKey($actorId));
            $this->cache->forget($this->lentKey($actorId));

            return;
        }

        $this->cache->put($this->workKey($actorId), $work->toArray(), self::KEPT_SECONDS_LIMIT);
        $this->cache->put($this->lentKey($actorId), $lent, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * The agent's waiting work; none waits when nothing was added.
     */
    private function workOf(string $actorId): TerminalProcessWorkData
    {
        $stored = $this->cache->get($this->workKey($actorId), [
            'starts' => [],
            'stops' => [],
        ]);

        return TerminalProcessWorkData::from($stored);
    }

    /**
     * The cache key of the agent's waiting work.
     */
    private function workKey(string $actorId): string
    {
        return "terminal-processes:{$actorId}";
    }

    /**
     * The cache key of when each piece of the agent's waiting work was lent to its waiter, and how often.
     */
    private function lentKey(string $actorId): string
    {
        return "terminal-processes:{$actorId}:lent";
    }

    /**
     * The cache key of a process's reported output.
     */
    private function outputKey(string $processId): string
    {
        return "terminal-process-output:{$processId}";
    }
}
