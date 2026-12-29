<?php

declare(strict_types=1);

namespace App\Engine\Background\Console;

use App\Engine\Background\BackgroundWorker;
use App\Engine\Domains\SharedServices;
use App\Engine\Queue\RecordWorkerHeartbeat;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Sleep;
use Override;

/**
 * Runs the background work of the domains every second until it is stopped. It ends when the queue workers restart, as
 * after a domain was switched, and its container starts it anew with the domains as they are then.
 */
final class BackgroundRunner extends Command
{
    /**
     * Where the queue keeps the moment its workers were last requested to restart.
     */
    private const string RESTART_KEY = 'illuminate:queue:restart';

    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:run-background';

    /**
     * Whether a stop was requested, after which no new round starts.
     */
    private bool $isStopping = false;

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.background.console.background_runner.description'));
    }

    /**
     * Runs round after round and touches the heartbeat; once stopped, ends what the work started.
     */
    public function handle(
        BackgroundWorker $worker,
        RecordWorkerHeartbeat $heartbeat,
        Repository $cache,
        SharedServices $shared,
    ): int {
        $this->trap([SIGTERM, SIGINT], $this->requestStop(...));

        $this->info(__('core.engine.background.console.background_runner.started'));

        $this->runUntilStopped($worker, $heartbeat, $cache, $shared);

        $worker->stop();

        return self::SUCCESS;
    }

    /**
     * Runs a round each second, until a stop or a restart of the workers is requested.
     */
    private function runUntilStopped(
        BackgroundWorker $worker,
        RecordWorkerHeartbeat $heartbeat,
        Repository $cache,
        SharedServices $shared,
    ): void {
        $restart = $cache->get(self::RESTART_KEY);

        while (! $this->isStopping && $cache->get(self::RESTART_KEY) === $restart) {
            $shared->forget();

            $worker->run();

            $heartbeat->touch();

            Sleep::for(1)->second();
        }
    }

    /**
     * Ends the rounds after the one that runs.
     */
    private function requestStop(): void
    {
        $this->isStopping = true;
    }
}
