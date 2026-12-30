<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Machine\MachineShares;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Engine\Shell\FreeMemoryReader;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue;
use Illuminate\Process;
use Illuminate\Queue\LuaScripts;
use Illuminate\Queue\RedisQueue;
use Illuminate\Support\Sleep;

/**
 * Starts a worker process for each turn ready on the turns queue, one turn per worker, never more running at once than
 * the installation allows, and none while the journal updates: those turns wait for the new release.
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
     * How long a dispatcher that stops waits for its turns, within the grace compose.yaml gives the service.
     */
    private const int GRACE_SECONDS = 20;

    /**
     * How long it sleeps between two looks at them.
     */
    private const int LOOK_MILLISECONDS = 250;

    /**
     * How many rounds go between two looks at the turns that wait for an agent. The end of a turn lets the next one go at
     * once, so this only finds those whose worker was killed.
     */
    private const int ROUNDS_BETWEEN_LOOKS = 20;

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

    /**
     * How many turns stand as taken although their worker was killed; the next dispatcher puts those back in line.
     */
    private int $lostTurns = 0;

    public function __construct(
        private readonly Process\Factory $processes,
        private readonly Queue\Factory $queues,
        private readonly SettingDeclarationRegistry $declarations,
        private readonly Settings $settings,
        private readonly UpdateFolder $updates,
        private readonly WaitingTurnLine $waiting,
        private readonly TurnLock $lock,
        private readonly FreeMemoryReader $memory,
    ) {}

    /**
     * Forgets the workers that ended, then starts one worker for each turn ready now that no worker is on its way for,
     * while fewer than the allowed number run and no update is requested or runs; what a worker prints goes to
     * the output handler.
     *
     * @param  callable(string, string): void  $writeOutput
     */
    public function dispatch(callable $writeOutput): void
    {
        $this->round++;
        $this->workers = $this->runningWorkers();

        if ($this->isHeldByUpdate()) {
            return;
        }

        $this->moveWaitingTurns();

        // The workers first: one that takes its turn between the two looks is then counted twice, and never missed.
        $onTheirWay = $this->workersOnTheirWay();

        $this->startWorkers($this->readyTurns() - $onTheirWay, $writeOutput);
    }

    /**
     * Gives each agent that is free again its next waiting turn: one at a time, as the worker that takes it needs a while
     * to hold the agent's lock.
     */
    private function moveWaitingTurns(): void
    {
        if ($this->round % self::ROUNDS_BETWEEN_LOOKS !== 1) {
            return;
        }

        foreach ($this->waiting->agents() as $actorId) {
            if (! $this->lock->isTaken($actorId)) {
                $this->waiting->moveFirst($actorId);
            }
        }
    }

    /**
     * Starts a worker for each of the ready turns, up to the number that may run at once and while the machine has memory
     * for one more. The first always starts, so a full machine still works through its line.
     *
     * @param  int  $ready
     * @param  callable(string, string): void  $writeOutput
     */
    private function startWorkers(int $ready, callable $writeOutput): void
    {
        if ($ready < 1) {
            return;
        }

        $most = $this->mostAtOnce();

        for ($started = 0; $started < $ready && count($this->workers) < $most; $started++) {
            if (! $this->hasCapacityForAgent()) {
                return;
            }

            $process = $this->processes->newPendingProcess()->start(self::WORKER_COMMAND, $writeOutput);

            $this->workers[] = new TurnWorker($process, CarbonImmutable::now());
        }
    }

    /**
     * How many agents may work at once now, as the user may have changed it since the last turn.
     */
    private function mostAtOnce(): int
    {
        $this->declarations->forget();

        $chosen = $this->settings->numberOf(MachineShares::AGENTS_AT_ONCE);

        if ($chosen === MachineShares::NO_LIMIT) {
            return PHP_INT_MAX;
        }

        return $chosen;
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
     * Whether any current worker still has a turn.
     */
    public function hasRunningWorkers(): bool
    {
        return array_any($this->workers, self::isRunning(...));
    }

    /**
     * Gives the turns that still run a moment to end by themselves, and breaks off the others, as no new turn starts
     * meanwhile: the next dispatcher puts those back in line.
     */
    public function endWorkers(): void
    {
        $end = CarbonImmutable::now()->addSeconds(self::GRACE_SECONDS);

        while ($this->runningWorkers() !== [] && $end->isFuture()) {
            Sleep::for(self::LOOK_MILLISECONDS)->milliseconds();
        }

        foreach ($this->runningWorkers() as $worker) {
            $worker->breakOff();
        }

        $this->workers = [];
    }

    /**
     * The workers that did not end yet.
     *
     * @return list<TurnWorker>
     */
    private function runningWorkers(): array
    {
        return array_values(array_filter($this->workers, self::isRunning(...)));
    }

    /**
     * Whether an update is requested or runs, for which new turns wait.
     */
    private function isHeldByUpdate(): bool
    {
        return $this->updates->status()->isHoldingWork(CarbonImmutable::now());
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
     * How many running workers took no turn yet, as they still start.
     */
    private function workersOnTheirWay(): int
    {
        $running = count($this->workers);
        $taken = $this->queues->connection(TurnQueue::CONNECTION)->reservedSize();

        // No more are lost than are taken, as a claim that was cleared later is not there any more.
        $this->lostTurns = min($taken, max($this->lostTurns, $taken - $running));

        return $running - ($taken - $this->lostTurns);
    }

    /**
     * Whether the machine has memory for one more agent beside those that just started; always for the only one.
     */
    private function hasCapacityForAgent(): bool
    {
        if ($this->workers === []) {
            return true;
        }

        $growing = array_filter($this->workers, static fn (TurnWorker $worker): bool => $worker->isGrowing());

        return $this->memory->hasCapacityFor((count($growing) + 1) * MachineShares::STARTING_AGENT_BYTES);
    }

    /**
     * Whether the worker still runs.
     */
    private static function isRunning(TurnWorker $worker): bool
    {
        return $worker->isRunning();
    }
}
