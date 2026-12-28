<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Console;

use App\Engine\Sessions\Dto\WorkerShare;
use App\Engine\Sessions\HookEventWorker;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Repository;
use Override;

/**
 * Handles waiting hooks until it is stopped. It ends when the queue workers restart, as after a domain was switched, and
 * its container starts it anew with the domains as they are then.
 */
final class HookEventListener extends Command
{
    /**
     * Where the queue keeps the moment its workers were last requested to restart.
     */
    private const string RESTART_KEY = 'illuminate:queue:restart';

    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:handle-hook-events {--place=0} {--workers=1} {--parent=0}';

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
        $this->setDescription(__('core.engine.sessions.console.hook_event_listener.description'));
    }

    /**
     * Handles hooks round after round.
     */
    public function handle(HookEventWorker $worker, Repository $cache): int
    {
        $this->trap([SIGTERM, SIGINT], $this->requestStop(...));

        $this->info(__('core.engine.sessions.console.hook_event_listener.started'));

        $this->runUntilStopped($worker, $cache);

        return self::SUCCESS;
    }

    /**
     * Handles what waits and sleeps when nothing does, until a stop or a restart of the workers is requested.
     */
    private function runUntilStopped(HookEventWorker $worker, Repository $cache): void
    {
        $share = new WorkerShare((int) $this->option('place'), (int) $this->option('workers'));
        $restart = $cache->get(self::RESTART_KEY);
        $parent = (int) $this->option('parent');

        while ($this->canWork($parent) && $cache->get(self::RESTART_KEY) === $restart) {
            if ($worker->handleNext($share) === 0) {
                $worker->sleep($share);
            }
        }
    }

    /**
     * Whether the worker can take another round, including after its supervisor was killed.
     */
    private function canWork(int $parent): bool
    {
        return ! $this->isStopping && ($parent === 0 || posix_getppid() === $parent);
    }

    /**
     * Ends the rounds after the one that runs.
     */
    private function requestStop(): void
    {
        $this->isStopping = true;
    }
}
