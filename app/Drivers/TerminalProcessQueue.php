<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\TerminalProcessStartData;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Drivers\Enums\TerminalWorkType;
use App\Engine\Options\Option;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Support\PrintedText;
use Carbon\CarbonImmutable;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;
use Override;
use stdClass;

/**
 * Keeps the process starts and stops that wait for the waiter beside a terminal, each for the run whose waiter it is,
 * and in the cache what each process printed as the waiter reported it.
 */
final readonly class TerminalProcessQueue implements Contracts\TerminalProcessQueue
{
    /**
     * The table of the waiting work.
     */
    private const string TABLE = 'terminal_process_work';

    /**
     * How long waiting work and reported output are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * How long a piece of work lent to the waiter waits for the terminal to show it has it before it goes again.
     */
    private const int LENT_SECONDS_LIMIT = 20;

    /**
     * The most times one piece of work goes to the waiter; a start that never arrives is then left to the lost process
     * check.
     */
    private const int SENDS_LIMIT = 3;

    /**
     * How long a process counts as running after its waiter saw it, in seconds: a waiter with one reports every few
     * seconds.
     */
    private const int SEEN_SECONDS = 90;

    public function __construct(
        private CacheManager $cache,
        private ConnectionInterface $database,
        private Encrypter $encrypter,
        private DriverWorkSignals $signals,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasWork(string $runId): bool
    {
        return $this->workOf($runId)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addStart(string $runId, TerminalProcessStartData $start): void
    {
        $payload = $this->encrypter->encrypt($start->toArray());

        $this->add($runId, TerminalWorkType::Start, $start->process, $payload);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addStop(string $runId, string $processId): bool
    {
        return $this->database->transaction(function () use ($runId, $processId): bool {
            $start = $this->workOf($runId)->where('type', TerminalWorkType::Start)->where('reference', $processId);

            if ($start->clone()->where('sends', 0)->delete() > 0) {
                return true;
            }

            $start->delete();

            $this->add($runId, TerminalWorkType::Stop, $processId);

            return false;
        });
    }

    /**
     * Adds the end of parts of a shell line for the run's waiter.
     *
     * @param  string  $runId
     * @param  list<string>  $segmentIds
     */
    public function addSegmentStops(string $runId, array $segmentIds): void
    {
        foreach ($segmentIds as $segmentId) {
            $this->add($runId, TerminalWorkType::SegmentStop, $segmentId);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function take(string $runId, array $liveIds, array $startedIds): TerminalProcessWorkData
    {
        // Most polls find nothing: they read one index and take no lock.
        if (! $this->hasWork($runId)) {
            return TerminalProcessWorkData::from([
                'starts' => [],
                'stops' => [],
            ]);
        }

        return $this->database->transaction(
            fn (): TerminalProcessWorkData => $this->lend($runId, $liveIds, $startedIds),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dropStarts(string $runId): void
    {
        $this->workOf($runId)->where('type', TerminalWorkType::Start)->delete();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingStartsOf(string $runId): array
    {
        return $this->workOf($runId)
            ->where('type', TerminalWorkType::Start)
            ->orderBy('id')
            ->pluck('reference')
            ->map(strval(...))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepOutput(string $processId, string $output): void
    {
        $key = $this->outputKey($processId);
        $printed = PrintedText::clean($output);
        $isPrinted = Option::fromValue($printed)->isDefined();

        // The waiter sends the output only when it grew, and once more at the end.
        if ($isPrinted && $printed !== $this->cache->get($key)) {
            $this->cache->put("{$key}:at", now()->getTimestamp(), self::KEPT_SECONDS_LIMIT);
        }

        $this->cache->put($key, $printed, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepMemory(string $processId, UsedMemoryData $memory): void
    {
        $this->cache->put($this->memoryKey($processId), $memory->toReport(), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteRunning(array $ids): void
    {
        foreach ($ids as $id) {
            $this->cache->put($this->seenKey($id), true, self::SEEN_SECONDS);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSeenRunning(string $id): bool
    {
        return $this->cache->has($this->seenKey($id));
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
     * The most memory the process held until its machine last reported it; none when it reported none.
     *
     * @param  string  $processId
     * @return Option<UsedMemoryData>
     */
    public function memoryOf(string $processId): Option
    {
        return Option::fromValue($this->cache->get($this->memoryKey($processId)))->flatMap(UsedMemoryData::fromReport(...));
    }

    /**
     * Adds a piece of work for the run's waiter, once for the process or part it is about, and lets go of what no
     * waiter came for in a day.
     */
    private function add(string $runId, TerminalWorkType $type, string $reference, string $payload = ''): void
    {
        $oldest = CarbonImmutable::now()->subSeconds(self::KEPT_SECONDS_LIMIT);

        $this->table()->where('created_at', '<', $oldest)->delete();

        $added = $this->table()->insertOrIgnore([
            'id' => (string) Str::ulid(),
            'run_id' => $runId,
            'type' => $type,
            'reference' => $reference,
            'payload' => $payload,
            'created_at' => CarbonImmutable::now(),
        ]);

        if ($added > 0) {
            $this->signals->changedForRun($runId);
        }
    }

    /**
     * Lets go of the work the terminal has, and lends the waiter what of the rest is due. The parts of shell lines go
     * once: the journal sees by itself whether they ended.
     *
     * @param  string  $runId
     * @param  list<string>  $liveIds
     * @param  list<string>  $startedIds
     * @return TerminalProcessWorkData
     */
    private function lend(string $runId, array $liveIds, array $startedIds): TerminalProcessWorkData
    {
        $rows = $this->workOf($runId)->orderBy('id')->lockForUpdate()->get();
        $arrived = [...$liveIds, ...$startedIds];

        [$done, $kept] = $rows->partition(
            static fn (stdClass $row): bool => self::hasArrived($row, $liveIds, $arrived) || self::isGivenUp($row),
        );

        $due = $kept->filter(self::isDue(...));
        $lost = $done->concat($due->where('type', TerminalWorkType::SegmentStop->value));

        $this->table()->whereIn('id', $lost->pluck('id'))->delete();

        $this->table()->whereIn('id', $due->pluck('id'))->update([
            'lent_at' => CarbonImmutable::now(),
            'sends' => $this->database->raw('sends + 1'),
        ]);

        $starts = $due->where('type', TerminalWorkType::Start->value);
        $stops = $due->where('type', TerminalWorkType::Stop->value);
        $segments = $due->where('type', TerminalWorkType::SegmentStop->value);

        return TerminalProcessWorkData::from([
            'starts' => $starts->map($this->startIn(...))->values()->all(),
            'stops' => $stops->pluck('reference')->values()->all(),
            'segments' => $segments->pluck('reference')->values()->all(),
        ]);
    }

    /**
     * Whether the terminal shows it has the piece of work: a start whose process lives or reported its start, or a stop
     * that was sent and whose process no longer lives there.
     *
     * @param  stdClass  $row
     * @param  list<string>  $liveIds
     * @param  list<string>  $arrived
     * @return bool
     */
    private static function hasArrived(stdClass $row, array $liveIds, array $arrived): bool
    {
        return match (TerminalWorkType::from($row->type)) {
            TerminalWorkType::Start => in_array($row->reference, $arrived, true),
            TerminalWorkType::Stop => $row->sends > 0 && ! in_array($row->reference, $liveIds, true),
            TerminalWorkType::SegmentStop => false,
        };
    }

    /**
     * Whether the piece of work went to the waiter as often as it may, and waited after the last time.
     */
    private static function isGivenUp(stdClass $row): bool
    {
        return $row->sends >= self::SENDS_LIMIT && self::isDue($row);
    }

    /**
     * Whether the piece of work goes to the waiter now: never lent, or lent too long ago.
     */
    private static function isDue(stdClass $row): bool
    {
        $before = CarbonImmutable::now()->subSeconds(self::LENT_SECONDS_LIMIT);

        return Option::fromValue($row->lent_at)
            ->filter(static fn (string $lentAt): bool => CarbonImmutable::parse($lentAt)->isAfter($before))
            ->isEmpty();
    }

    /**
     * The start the row holds.
     */
    private function startIn(stdClass $row): TerminalProcessStartData
    {
        return TerminalProcessStartData::from($this->encrypter->decrypt($row->payload));
    }

    /**
     * The work that waits for the run's waiter.
     */
    private function workOf(string $runId): Builder
    {
        return $this->table()->where('run_id', $runId);
    }

    /**
     * The table of the waiting work.
     */
    private function table(): Builder
    {
        return $this->database->table(self::TABLE);
    }

    /**
     * The cache key of a process's reported output.
     */
    private function outputKey(string $processId): string
    {
        return "terminal-process-output:{$processId}";
    }

    /**
     * The cache key of the memory a process was reported to hold.
     */
    private function memoryKey(string $processId): string
    {
        return "terminal-process-memory:{$processId}";
    }

    /**
     * The cache key that a process was seen running under.
     */
    private function seenKey(string $id): string
    {
        return "terminal-process-seen:{$id}";
    }
}
