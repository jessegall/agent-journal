<?php

declare(strict_types=1);

namespace App\Engine\Machine;

use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Options\Option;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps what terminals report about the memory of the computer they are on, which no container of the journal can see.
 */
#[Scoped]
final readonly class ReportedMemoryCache
{
    /**
     * The seconds a report counts, as the memory of a computer changes all the time.
     */
    private const int REPORT_SECONDS = 120;

    /**
     * Where the size of the computer that reported last is kept, which stays the same.
     */
    private const string TOTAL_KEY = 'machine-memory:total';

    public function __construct(private Repository $cache) {}

    /**
     * Records the memory of the computer the agent's terminal is on.
     */
    public function record(string $actorId, ReportedMemory $memory): void
    {
        $this->cache->put($this->keyOf($actorId), $memory->isShort, self::REPORT_SECONDS);

        if ($this->totalBytes()->getOrElse(0) !== $memory->totalBytes) {
            $this->cache->forever(self::TOTAL_KEY, $memory->totalBytes);
        }
    }

    /**
     * Whether the computer of the agent's terminal is short of memory; not when it did not report lately.
     */
    public function isShort(string $actorId): bool
    {
        return $this->cache->get($this->keyOf($actorId)) === true;
    }

    /**
     * All the memory of the computer that reported last; none before the first report.
     *
     * @return Option<int>
     */
    public function totalBytes(): Option
    {
        return Option::fromValue($this->cache->get(self::TOTAL_KEY))->map(intval(...));
    }

    /**
     * The cache key of the report of the agent's terminal.
     */
    private function keyOf(string $actorId): string
    {
        return "machine-memory:{$actorId}";
    }
}
