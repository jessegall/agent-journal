<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Queue;
use Illuminate\Process;
use Illuminate\Queue\LuaScripts;
use Illuminate\Queue\RedisQueue;

/**
 * Starts a worker process for each turn ready on the turns queue, one turn per worker, never more running at once than
 * the installation allows.
 */
final class TurnDispatcher
{
    /**
     * The command of a worker that runs one turn and ends.
     */
    private const array WORKER_COMMAND = [
        'php',
        'artisan',
        'queue:work',
        TurnQueue::CONNECTION,
        '--once',
        '--timeout=0',
        '--sleep=0',
    ];

    /**
     * The workers started that may still run.
     *
     * @var list<TurnWorker>
     */
    private array $workers = [];

    /**
     * How many rounds have run.
     */
    private int $round = 0;

    public function __construct(
        private readonly Process\Factory $processes,
        private readonly Queue\Factory $queues,
        #[Config('journal.turns.most')]
        private readonly int $most,
    ) {}

    /**
     * Forgets the workers that ended, then starts one worker for each turn ready now and not taken by a worker just
     * started, while fewer than the allowed number run; what a worker prints goes to the output handler.
     *
     * @param  callable(string, string): void  $writeOutput
     */
    public function dispatch(callable $writeOutput): void
    {
        $this->round++;
        $this->workers = array_values(array_filter($this->workers, self::isRunning(...)));

        $ready = $this->readyTurns() - $this->claimingWorkers();

        while ($ready > 0 && count($this->workers) < $this->most) {
            $process = $this->processes->newPendingProcess()->start(self::WORKER_COMMAND, $writeOutput);

            $this->workers[] = new TurnWorker($process, $this->round);

            $ready--;
        }
    }

    /**
     * Puts every turn a worker had claimed back in line, for a dispatcher that starts while none of its workers runs:
     * a worker that ended with an earlier dispatcher never finishes the turn it held.
     */
    public function releaseClaimedTurns(): void
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if ($queue instanceof RedisQueue) {
            $line = $queue->getQueue(null);
            $script = LuaScripts::migrateExpiredJobs();

            $arguments = ["{$line}:reserved", $line, "{$line}:notify", '+inf', -1];

            $queue->getConnection()->command('eval', [$script, $arguments, 3]);
        }
    }

    /**
     * Waits until every worker started has ended.
     */
    public function waitForWorkers(): void
    {
        foreach ($this->workers as $worker) {
            $worker->waitUntilEnded();
        }

        $this->workers = [];
    }

    /**
     * How many turns wait on the turns queue to run now, those whose delay is over included; a turn still delayed or taken
     * by a worker is left out.
     */
    private function readyTurns(): int
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if ($queue instanceof RedisQueue) {
            $line = $queue->getQueue(null);

            $queue->migrateExpiredJobs("{$line}:delayed", $line);
        }

        return $queue->pendingSize();
    }

    /**
     * How many running workers started so recently that the turn each takes may still count as ready.
     */
    private function claimingWorkers(): int
    {
        return count(array_filter($this->workers, $this->isClaiming(...)));
    }

    /**
     * Whether the worker started within the last few rounds.
     */
    private function isClaiming(TurnWorker $worker): bool
    {
        return $worker->isClaiming($this->round);
    }

    /**
     * Whether the worker still runs.
     */
    private static function isRunning(TurnWorker $worker): bool
    {
        return $worker->isRunning();
    }
}
