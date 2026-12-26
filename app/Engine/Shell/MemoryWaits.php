<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\MemoryShortage;
use App\Engine\Shell\Dto\MemoryWait;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Jobs\TryProcessLineAgain;
use App\Engine\Shell\Models\Process;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\Queue;
use Psr\Log\LoggerInterface;

/**
 * Keeps which command at the front of the line waits for free memory, has the line tried again after a while, and
 * writes in the log how long each waited.
 */
final readonly class MemoryWaits
{
    /**
     * Where the wait of a lane is kept, one for the short processes and one for the others.
     */
    private const string WAIT_KEY = 'process-line:memory-wait:%s';

    /**
     * Where is kept that the next try is on its way.
     */
    private const string TRY_KEY = 'process-line:next-try';

    /**
     * The seconds until the line is tried again.
     */
    private const int TRY_SECONDS = 10;

    /**
     * The seconds a wait is kept without a new try, after which it is over, as when its command was stopped.
     */
    private const int KEPT_SECONDS = 60;

    public function __construct(
        private Repository $cache,
        private Queue $queue,
        private LoggerInterface $log,
    ) {}

    /**
     * Records that the first command in the line waits for memory, and has the line tried again.
     */
    public function hold(Process $process, MemoryShortage $shortage): void
    {
        $since = $this->waitOf($process)
            ->map(static fn (MemoryWait $wait): int => $wait->since)
            ->getOrElse(now()->getTimestamp());

        $wait = ['processId' => $process->id, 'since' => $since, 'shortage' => get_object_vars($shortage)];

        $this->cache->put(self::keyOf($process), $wait, self::KEPT_SECONDS);

        if ($this->cache->add(self::TRY_KEY, true, self::TRY_SECONDS - 1)) {
            $this->queue->later(self::TRY_SECONDS, new TryProcessLineAgain());
        }
    }

    /**
     * Ends the wait of a command that starts now, and writes in the log how long it was and what the command counted for.
     */
    public function release(Process $process): void
    {
        foreach ($this->waitOf($process) as $wait) {
            $this->clear($process);

            $this->log->info('A command waited for free memory', [
                'process' => $process->number->getOrElse(0),
                'seconds' => now()->getTimestamp() - $wait->since,
                'needed_bytes' => $wait->shortage->neededBytes,
                'free_bytes' => $wait->shortage->freeBytes,
                'is_of_terminal' => $wait->shortage->isOfTerminal,
            ]);
        }
    }

    /**
     * Ends any wait, as a command from the line started, so the one that waited is gone or runs.
     */
    public function clear(Process $process): void
    {
        $this->cache->forget(self::keyOf($process));
    }

    /**
     * The wait the lane of the process has now; none while there is room.
     *
     * @param  Process  $process
     * @return Option<MemoryWait>
     */
    private function waitBeside(Process $process): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($process)))->map(MemoryWait::from(...));
    }

    /**
     * Why the process does not start yet; none for one that left the line, or while its lane does not wait for memory.
     *
     * @param  Process  $process
     * @return Option<string>
     */
    public function reasonFor(Process $process): Option
    {
        if ($process->status->isNot(ProcessStatus::Queued)) {
            return new None();
        }

        return $this->waitBeside($process)->map(static fn (MemoryWait $wait): string => $wait->reason());
    }

    /**
     * The wait of the command; none when it does not wait for memory.
     *
     * @param  Process  $process
     * @return Option<MemoryWait>
     */
    private function waitOf(Process $process): Option
    {
        return $this->waitBeside($process)->filter(
            static fn (MemoryWait $wait): bool => $wait->processId === $process->id,
        );
    }

    /**
     * Where the wait of the lane of the process is kept.
     */
    private static function keyOf(Process $process): string
    {
        $lane = $process->is_short ? 'short' : 'long';

        return sprintf(self::WAIT_KEY, $lane);
    }
}
