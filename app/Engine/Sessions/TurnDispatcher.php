<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Machine\MachineShares;
use App\Engine\Queue\LineCounter;
use App\Engine\Queue\StartedWorkers;
use App\Engine\Sessions\Events\TurnsHeldBack;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Engine\Shell\FreeMemoryReader;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Sleep;

/**
 * Starts a worker process for each turn ready on the turns queue, one turn per worker, never more running at once than
 * the installation allows, and none while an update holds new work.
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
     * How many rounds have run.
     */
    private int $round = 0;

    /**
     * How many turns stood in line without a place at the last look.
     */
    private int $heldBack = 0;

    public function __construct(
        private readonly StartedWorkers $workers,
        private readonly LineCounter $counter,
        private readonly ClaimedTurns $claimed,
        private readonly Application $application,
        private readonly SettingDeclarationRegistry $declarations,
        private readonly Settings $settings,
        private readonly UpdateFolder $updates,
        private readonly WaitingTurnLine $waiting,
        private readonly TurnLock $lock,
        private readonly FreeMemoryReader $memory,
        private readonly HeldTurns $held,
        private readonly TurnOrder $order,
        private readonly Dispatcher $events,
    ) {}

    /**
     * Forgets the workers that ended, then starts one worker for each turn ready now that no worker is on its way for,
     * while fewer than the allowed number run and no update holds new work; what a worker prints goes to
     * the output handler. The turns a person waits for stand in front.
     *
     * @param  callable(string, string): void  $writeOutput
     */
    public function dispatch(callable $writeOutput): void
    {
        $this->round++;

        $this->workers->countRunning();

        if ($this->isHeldByUpdate()) {
            return;
        }

        $this->moveWaitingTurns();

        if ($this->isLookRound()) {
            $this->claimed->release();
        }

        // The workers first: one that takes its turn between the two looks is then counted twice, and never missed.
        $onTheirWay = $this->workers->countFree($this->counter->countTaken(TurnQueue::CONNECTION));
        $ready = $this->counter->countReady(TurnQueue::CONNECTION);

        if ($ready > 1) {
            $this->order->putPeopleFirst();
        }

        $waiting = $ready - $onTheirWay;

        $this->tellHeldBack($waiting - $this->startWorkers($waiting, $writeOutput));
    }

    /**
     * Gives each agent that is free again its next waiting turn: one at a time, as the worker that takes it needs a while
     * to hold the agent's lock.
     */
    private function moveWaitingTurns(): void
    {
        if (! $this->isLookRound()) {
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
     * for one more. The first always starts, so a full machine still works through its line. A turn that only waits for its
     * provider takes no place.
     *
     * @param  int  $ready
     * @param  callable(string, string): void  $writeOutput
     * @return int how many it started
     */
    private function startWorkers(int $ready, callable $writeOutput): int
    {
        if ($ready < 1) {
            return 0;
        }

        $most = $this->mostAtOnce();
        $held = $this->held->count();
        $started = 0;

        while ($started < $ready && $this->workers->count() - $held < $most && $this->hasCapacityForAgent($held)) {
            $this->workers->start(self::WORKER_COMMAND, $writeOutput);

            $started++;
        }

        return $started;
    }

    /**
     * Reports that turns stand in line without a place: at once when there are more of them, and every few seconds while
     * some do, as others may stand there by then.
     */
    private function tellHeldBack(int $count): void
    {
        if ($count > $this->heldBack || ($count > 0 && $this->isLookRound())) {
            $this->events->dispatch(new TurnsHeldBack($count));
        }

        $this->heldBack = max(0, $count);
    }

    /**
     * Whether this round looks at what no event reports.
     */
    private function isLookRound(): bool
    {
        return $this->round % self::ROUNDS_BETWEEN_LOOKS === 1;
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
     * Puts the turns whose worker is gone back in line.
     */
    public function releaseClaimedTurns(): void
    {
        $this->claimed->release();
    }

    /**
     * Whether any current worker still has a turn.
     */
    public function hasRunningWorkers(): bool
    {
        return $this->workers->countRunning() > 0;
    }

    /**
     * Gives the turns that still run a moment to end by themselves, and breaks off the others, as no new turn starts
     * meanwhile: the next dispatcher puts those back in line.
     */
    public function endWorkers(): void
    {
        $end = CarbonImmutable::now()->addSeconds(self::GRACE_SECONDS);

        while ($this->hasRunningWorkers() && $end->isFuture()) {
            Sleep::for(self::LOOK_MILLISECONDS)->milliseconds();
        }

        $this->workers->breakOff();
    }

    /**
     * Whether new turns wait: while requests are held, or while an update says it waits for agents to end.
     */
    private function isHeldByUpdate(): bool
    {
        return $this->application->isDownForMaintenance()
            || $this->updates->status()->isHoldingTurns(CarbonImmutable::now());
    }

    /**
     * Whether the machine has memory for one more agent beside those that just started; always for the only one. The
     * turns that only wait for their provider do not count as work.
     */
    private function hasCapacityForAgent(int $held): bool
    {
        if ($this->workers->count() === 0) {
            return true;
        }

        return $this->memory->hasCapacityForAgent($this->workers->count() - $held, $this->workers->countGrowing());
    }
}
