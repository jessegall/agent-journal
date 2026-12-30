<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Support\PrintedText;
use Illuminate\Cache\CacheManager;
use Override;

/**
 * Keeps in the cache what the waiter beside a terminal reported of its processes: what each printed, the memory it held
 * and when it was last seen running.
 */
final readonly class TerminalProcessReports implements Contracts\TerminalProcessReports
{
    /**
     * How long what was reported is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * How many bytes of the end of the output are kept, as many as a waiter sends of it at once.
     */
    private const int KEPT_BYTES_LIMIT = 262144;

    /**
     * How long a process counts as running after its waiter saw it, in seconds: a waiter with one reports every few
     * seconds.
     */
    private const int SEEN_SECONDS = 90;

    public function __construct(private CacheManager $cache) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepOutput(string $processId, string $output, Option $size = new None()): void
    {
        $key = $this->outputKey($processId);

        // The waiter sends the output only when it grew, and once more at the end.
        if (strlen($output) > 0 && $output !== $this->cache->get($key)) {
            $this->cache->put("{$key}:at", now()->getTimestamp(), self::KEPT_SECONDS_LIMIT);
        }

        $this->cache->put($key, $output, self::KEPT_SECONDS_LIMIT);

        foreach ($size as $bytes) {
            $this->cache->put("{$key}:size", $bytes, self::KEPT_SECONDS_LIMIT);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addOutput(string $processId, string $output, int $from): bool
    {
        $key = $this->outputKey($processId);

        if ((int) $this->cache->get("{$key}:size", -1) !== $from) {
            return false;
        }

        $kept = substr($this->cache->get($key).$output, -self::KEPT_BYTES_LIMIT);

        $this->keepOutput($processId, $kept, new Some($from + strlen($output)));

        return true;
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
    #[Override]
    public function outputOf(string $processId): Option
    {
        return Option::fromValue($this->cache->get($this->outputKey($processId)))
            ->map(PrintedText::clean(...))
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
        return Option::fromValue(
            $this->cache->get($this->memoryKey($processId)),
        )->flatMap(UsedMemoryData::fromReport(...));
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
