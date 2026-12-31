<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\LinePlace;
use App\Engine\Shell\Dto\LineShortage;
use App\Engine\Shell\Dto\LineWait;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Jobs\TryProcessLineAgain;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\Queue;
use Psr\Log\LoggerInterface;

/**
 * Keeps which command at the front of the line waits for memory or the processor, has the line tried again, and
 * writes in the log how long each waited.
 */
#[Scoped]
final readonly class LineWaits
{
    /**
     * Where the wait of a lane is kept, one for the short processes and one for the others.
     */
    private const string WAIT_KEY = 'process-line:wait:%s';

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
     * Records that the first command in the line waits, and has the line tried again.
     */
    public function hold(LinePlace $place, LineShortage $shortage): void
    {
        $since = $this->waitOf($place)
            ->map(static fn (LineWait $wait): int => $wait->since)
            ->getOrElse(now()->getTimestamp());

        $stored = [
            ...get_object_vars($shortage),
            'cause' => $shortage->cause->value,
        ];

        $wait = [
            'processId' => $place->processId,
            'since' => $since,
            'shortage' => $stored,
        ];

        $this->cache->put(self::keyOf($place), $wait, self::KEPT_SECONDS);

        if ($this->cache->add(self::TRY_KEY, true, self::TRY_SECONDS - 1)) {
            $this->queue->later(self::TRY_SECONDS, new TryProcessLineAgain());
        }
    }

    /**
     * Ends the wait of a command that starts now, and writes in the log how long it was and what the command counted for.
     */
    public function release(LinePlace $place): void
    {
        foreach ($this->waitOf($place) as $wait) {
            $this->clear($place);

            $this->log->info('A command waited in the line', [
                'process' => $place->number,
                'seconds' => now()->getTimestamp() - $wait->since,
                'cause' => $wait->shortage->cause->value,
                'needed_bytes' => $wait->shortage->neededBytes,
                'free_bytes' => $wait->shortage->freeBytes,
            ]);
        }
    }

    /**
     * Ends any wait, as a command from the line started, so the one that waited is gone or runs.
     */
    public function clear(LinePlace $place): void
    {
        $this->cache->forget(self::keyOf($place));
    }

    /**
     * The wait the lane of the process has now; none while there is room.
     *
     * @param  LinePlace  $place
     * @return Option<LineWait>
     */
    private function waitBeside(LinePlace $place): Option
    {
        if ($place->isPlaced) {
            return new None();
        }

        return Option::fromValue($this->cache->get(self::keyOf($place)))->map(LineWait::from(...));
    }

    /**
     * Why the process does not start yet; none for one that left the line, or while its lane does not wait.
     *
     * @param  LinePlace  $place
     * @return Option<string>
     */
    public function reasonFor(LinePlace $place): Option
    {
        return $this->holdingUp($place)->map(static fn (LineWait $wait): string => $wait->reason());
    }

    /**
     * The wait that holds the process in the line, also when it is that of one before it; none for one that left.
     *
     * @param  LinePlace  $place
     * @return Option<LineWait>
     */
    public function holdingUp(LinePlace $place): Option
    {
        if ($place->status->isNot(ProcessStatus::Queued)) {
            return new None();
        }

        return $this->waitBeside($place)->filter(self::concerns(?, $place));
    }

    /**
     * Whether the line holds the process up because too little memory is free for it.
     */
    public function isShortOfMemory(LinePlace $place): bool
    {
        if ($place->status->isNot(ProcessStatus::Queued)) {
            return false;
        }

        return $this->waitBeside($place)
            ->filter(static fn (LineWait $wait): bool => ! $wait->shortage->isForProcessor())
            ->isDefined();
    }

    /**
     * The wait of the command; none when it does not wait.
     *
     * @param  LinePlace  $place
     * @return Option<LineWait>
     */
    private function waitOf(LinePlace $place): Option
    {
        return $this->waitBeside($place)->filter(
            static fn (LineWait $wait): bool => $wait->processId === $place->processId,
        );
    }

    /**
     * Whether the wait holds for the process too: the processor of the journal holds nothing on a connected machine.
     */
    private static function concerns(LineWait $wait, LinePlace $place): bool
    {
        return ! $wait->shortage->isForProcessor() || $place->executionHost->isEmpty();
    }

    /**
     * Where the wait of the lane of the process is kept.
     */
    private static function keyOf(LinePlace $place): string
    {
        $lane = $place->isShort ? 'short' : 'long';

        return sprintf(self::WAIT_KEY, $lane);
    }
}
