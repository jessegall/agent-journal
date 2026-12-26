<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Console;

use App\Engine\Queue\RecordWorkerHeartbeat;
use App\Engine\Sessions\HookEventWorker;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Repository;
use Override;

/**
 * Handles waiting hooks until it is stopped. It ends when the queue workers restart, as after a domain was switched, and
 * its container starts it anew with the domains as they are then.
 */
final class HookEventRunner extends Command
{
    /**
     * Where the queue keeps the moment its workers were last requested to restart.
     */
    private const string RESTART_KEY = 'illuminate:queue:restart';

    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:handle-hook-events';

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
        $this->setDescription(__('core.engine.sessions.console.hook_event_runner.description'));
    }

    /**
     * Handles hooks round after round and touches the heartbeat.
     */
    public function handle(HookEventWorker $worker, RecordWorkerHeartbeat $heartbeat, Repository $cache): int
    {
        $this->trap([SIGTERM, SIGINT], $this->requestStop(...));

        $this->info(__('core.engine.sessions.console.hook_event_runner.started'));

        $this->runUntilStopped($worker, $heartbeat, $cache);

        return self::SUCCESS;
    }

    /**
     * Handles what waits and sleeps when nothing does, until a stop or a restart of the workers is requested.
     */
    private function runUntilStopped(HookEventWorker $worker, RecordWorkerHeartbeat $heartbeat, Repository $cache): void
    {
        $restart = $cache->get(self::RESTART_KEY);

        while (! $this->isStopping && $cache->get(self::RESTART_KEY) === $restart) {
            if ($worker->handleNext() === 0) {
                $worker->sleep();
            }

            $heartbeat->touch();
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
