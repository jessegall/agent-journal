<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Console;

use App\Engine\Domains\SharedServices;
use App\Engine\Queue\RecordWorkerHeartbeat;
use App\Engine\Sessions\TurnDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Sleep;
use Override;

/**
 * Runs the turn dispatcher every quarter of a second until it is stopped, then waits for the turns that run to end.
 */
final class TurnDispatcherRunner extends Command
{
    /**
     * The milliseconds between two rounds.
     */
    private const int ROUND_MILLISECONDS = 250;

    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:dispatch-turns';

    /**
     * Whether a stop was requested, after which no new turn starts.
     */
    private bool $isStopping = false;

    private bool $isRetiring = false;

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.sessions.console.turn_dispatcher_runner.description'));
    }

    /**
     * Starts the workers of ready turns round after round and touches the heartbeat; once stopped, ends them.
     */
    public function handle(
        TurnDispatcher $dispatcher,
        RecordWorkerHeartbeat $heartbeat,
        SharedServices $shared,
    ): int {
        $this->trap([SIGTERM, SIGINT], $this->stop(...));
        $this->trap(SIGUSR1, $this->retire(...));

        $this->info(__('core.engine.sessions.console.turn_dispatcher_runner.started'));

        $dispatcher->releaseClaimedTurns();

        while (! $this->isStopping) {
            if ($this->isRetiring) {
                if (! $dispatcher->hasRunningWorkers()) {
                    return self::SUCCESS;
                }

                $heartbeat->touch();

                Sleep::for(self::ROUND_MILLISECONDS)->milliseconds();

                continue;
            }

            $shared->forget();

            $this->runRound($dispatcher, $heartbeat);
        }

        $dispatcher->endWorkers();

        return self::SUCCESS;
    }

    /**
     * Starts the workers of the turns ready now, touches the heartbeat and waits for the next round.
     */
    private function runRound(TurnDispatcher $dispatcher, RecordWorkerHeartbeat $heartbeat): void
    {
        $dispatcher->dispatch($this->writeWorkerOutput(...));

        $heartbeat->touch();

        Sleep::for(self::ROUND_MILLISECONDS)->milliseconds();
    }

    /**
     * Writes what a turn's worker printed to the dispatcher's own output, so the service's log shows each turn.
     */
    private function writeWorkerOutput(string $type, string $output): void
    {
        $this->output->write($output);
    }

    /**
     * Stops starting new turns.
     */
    private function stop(): void
    {
        $this->isStopping = true;
    }

    /**
     * Stops taking turns and leaves each current worker running until it finishes.
     */
    private function retire(): void
    {
        $this->isRetiring = true;
    }
}
