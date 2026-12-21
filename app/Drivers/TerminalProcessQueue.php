<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\TerminalProcessStartData;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Drivers\Data\TerminalSubagentStartData;
use App\Engine\Options\Option;
use Illuminate\Cache\CacheManager;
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

    public function __construct(private CacheManager $cache) {}

    /**
     * Adds a start for the agent's waiter.
     */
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
     * {@inheritDoc}
     */
    #[Override]
    public function addSubagent(string $parentActorId, TerminalSubagentStartData $subagent): void
    {
        $this->add($parentActorId, TerminalProcessWorkData::ofSubagent($subagent));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function take(string $actorId): TerminalProcessWorkData
    {
        $lock = $this->cache->lock($this->workKey($actorId).':lock', self::LOCK_SECONDS_LIMIT);

        return $lock->block(self::LOCK_SECONDS_LIMIT, fn (): TerminalProcessWorkData => $this->pull($actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepOutput(string $processId, string $output): void
    {
        $this->cache->put($this->outputKey($processId), $output, self::KEPT_SECONDS_LIMIT);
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
        return Option::fromValue($this->cache->get($this->outputKey($processId)));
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
     * The agent's waiting work, removed from the cache.
     */
    private function pull(string $actorId): TerminalProcessWorkData
    {
        $work = $this->workOf($actorId);

        $this->cache->forget($this->workKey($actorId));

        return $work;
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
     * The cache key of a process's reported output.
     */
    private function outputKey(string $processId): string
    {
        return "terminal-process-output:{$processId}";
    }
}
