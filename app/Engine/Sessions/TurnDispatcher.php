<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Machine\MachineShares;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\StoredSettingValues;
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
     * The workers started that may still run.
     *
     * @var list<TurnWorker>
     */
    private array $workers = [];

    /**
     * The rounds in which an agent got its next waiting turn back, by its actor.
     *
     * @var array<string, int>
     */
    private array $movedRounds = [];

    /**
     * How many rounds have run.
     */
    private int $round = 0;

    public function __construct(
        private readonly Process\Factory $processes,
        private readonly Queue\Factory $queues,
        private readonly StoredSettingValues $chosen,
        private readonly MachineShares $shares,
        private readonly UpdateFolder $updates,
        private readonly WaitingTurnLine $waiting,
        private readonly TurnLock $lock,
        private readonly FreeMemoryReader $memory,
    ) {}

    /**
     * Forgets the workers that ended, then starts one worker for each turn ready now and not taken by a worker just
     * started, while fewer than the allowed number run and no update is requested or runs; what a worker prints goes to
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

        $ready = $this->readyTurns() - $this->claimingWorkers();

        $this->startWorkers($ready, $writeOutput);
    }

    /**
     * Gives each agent that is free again its next waiting turn: one at a time, as the worker that takes it needs a few
     * rounds to hold the agent's lock.
     */
    private function moveWaitingTurns(): void
    {
        $this->movedRounds = array_filter($this->movedRounds, $this->isRecent(...));

        foreach (array_diff($this->waiting->agents(), array_keys($this->movedRounds)) as $actorId) {
            if ($this->lock->isTaken($actorId)) {
                continue;
            }

            $this->waiting->moveFirst($actorId);

            $this->movedRounds[$actorId] = $this->round;
        }
    }

    /**
     * Whether a worker started in the round may still be on its way to its turn.
     */
    private function isRecent(int $round): bool
    {
        return $this->round - $round < TurnWorker::CLAIMING_ROUNDS;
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

            $this->workers[] = new TurnWorker($process, $this->round, CarbonImmutable::now());
        }
    }

    /**
     * How many agents may work at once now, as the user may have changed it since the last turn.
     */
    private function mostAtOnce(): int
    {
        $this->chosen->forget();

        return $this->chosen->find(MachineShares::AGENTS_AT_ONCE)
            ->map(static fn (SettingValue $chosen): int => (int) $chosen->value)
            ->getOrCall($this->shares->agentsAtOnce(...));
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
        return $this->updates->status()->isUpdating(CarbonImmutable::now());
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
     * Whether the machine has memory for one more agent beside those that just started; always for the only one.
     */
    private function hasCapacityForAgent(): bool
    {
        if ($this->workers === []) {
            return true;
        }

        $growing = array_filter($this->workers, static fn (TurnWorker $worker): bool => $worker->isGrowing());

        return $this->memory->hasCapacityFor((count($growing) + 1) * MachineShares::AGENT_BYTES);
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
