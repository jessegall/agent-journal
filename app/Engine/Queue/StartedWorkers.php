<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use Carbon\CarbonImmutable;
use Illuminate\Process\Factory;

/**
 * The workers started for one line that may still run.
 */
final class StartedWorkers
{
    /**
     * What a worker leaves out of the settings it gets: the heartbeat is that of the program that starts workers.
     */
    private const array LEFT_OUT = ['JOURNAL_WORKER_HEARTBEAT' => false];

    /**
     * The workers that ran at the last look.
     *
     * @var list<StartedWorker>
     */
    private array $workers = [];

    /**
     * How many jobs stand as taken although none of these workers has them, as when a worker was killed.
     */
    private int $strayJobs = 0;

    public function __construct(private readonly Factory $processes) {}

    /**
     * Starts one more worker with the command; what it prints goes to the output handler.
     *
     * @param  list<string>  $command
     * @param  callable(string, string): void  $writeOutput
     */
    public function start(array $command, callable $writeOutput): void
    {
        $process = $this->processes->newPendingProcess()
            ->forever()
            ->env(self::LEFT_OUT)
            ->start($command, $writeOutput);

        $this->workers[] = new StartedWorker($process, CarbonImmutable::now());
    }

    /**
     * Leaves out the workers that ended, and gives how many still run.
     */
    public function countRunning(): int
    {
        $this->workers = array_values(array_filter($this->workers, self::isRunning(...)));

        return count($this->workers);
    }

    /**
     * How many workers there were at the last look, with those started since.
     */
    public function count(): int
    {
        return count($this->workers);
    }

    /**
     * How many of them started so recently that their memory is not taken yet.
     */
    public function countGrowing(): int
    {
        return count(array_filter($this->workers, self::isGrowing(...)));
    }

    /**
     * How many of them have no job, while so many jobs of the line are taken.
     */
    public function countFree(int $takenJobs): int
    {
        $running = count($this->workers);

        // No more are stray than are taken, as a claim that was cleared later is not there any more.
        $this->strayJobs = min($takenJobs, max($this->strayJobs, $takenJobs - $running));

        // One that started a while ago has its job, also when a claim of another program ended meanwhile.
        return min($running - ($takenJobs - $this->strayJobs), count(array_filter($this->workers, self::isStarting(...))));
    }

    /**
     * Lets each worker finish the job it has.
     */
    public function finish(): void
    {
        foreach ($this->workers as $worker) {
            $worker->finish();
        }
    }

    /**
     * Breaks off each worker that still runs.
     */
    public function breakOff(): void
    {
        $this->countRunning();

        foreach ($this->workers as $worker) {
            $worker->breakOff();
        }

        $this->workers = [];
    }

    /**
     * Whether the worker still runs.
     */
    private static function isRunning(StartedWorker $worker): bool
    {
        return $worker->isRunning();
    }

    /**
     * Whether the worker may not have claimed its job yet.
     */
    private static function isStarting(StartedWorker $worker): bool
    {
        return $worker->isStarting();
    }

    /**
     * Whether the worker started recently.
     */
    private static function isGrowing(StartedWorker $worker): bool
    {
        return $worker->isGrowing();
    }
}
