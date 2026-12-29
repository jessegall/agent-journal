<?php

declare(strict_types=1);

namespace App\Engine\Shell\Console;

use App\Engine\Domains\SharedServices;
use App\Engine\Queue\RecordWorkerHeartbeat;
use App\Engine\Shell\Signals\SignalListener;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Sleep;
use Override;
use RedisException;

/**
 * Runs the signal listener until it is stopped, and connects again whenever the signals Redis was away. It ends when the
 * queue workers restart, as after a domain was switched, and its container starts it anew with the domains as they are
 * then; signals sent meanwhile wait in their Redis.
 */
final class SignalListenerRunner extends Command
{
    /**
     * Where the queue keeps the moment its workers were last requested to restart.
     */
    private const string RESTART_KEY = 'illuminate:queue:restart';

    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:listen-signals';

    /**
     * Whether a stop was requested, after which no new signal is read.
     */
    private bool $isStopping = false;

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.shell.console.signal_listener_runner.description'));
    }

    /**
     * Connects and listens, round after round, and waits a second before it connects again.
     */
    public function handle(
        SignalListener $listener,
        RecordWorkerHeartbeat $heartbeat,
        Repository $cache,
        SharedServices $shared,
    ): int {
        $this->trap([SIGTERM, SIGINT], $this->stop(...));

        $restart = $cache->get(self::RESTART_KEY);

        while (! $this->isStopping) {
            try {
                $this->listen($listener, $heartbeat, $cache, $restart, $shared);
            } catch (FileNotFoundException|RedisException $failure) {
                $this->waitAfter($failure, $heartbeat);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Listens on one connection until the stop or a restart of the workers, and touches the heartbeat after each round.
     */
    private function listen(
        SignalListener $listener,
        RecordWorkerHeartbeat $heartbeat,
        Repository $cache,
        mixed $restart,
        SharedServices $shared,
    ): void {
        $listener->connect();

        $this->info(__('core.engine.shell.console.signal_listener_runner.started'));

        while (! $this->isStopping) {
            $shared->forget();

            $listener->listen();

            $heartbeat->touch();

            if ($cache->get(self::RESTART_KEY) !== $restart) {
                $this->stop();
            }
        }
    }

    /**
     * Prints why the connection was lost, and waits a second before the next one.
     */
    private function waitAfter(FileNotFoundException|RedisException $failure, RecordWorkerHeartbeat $heartbeat): void
    {
        $this->error($failure->getMessage());

        $heartbeat->touch();

        Sleep::for(1)->second();
    }

    /**
     * Stops reading new signals.
     */
    private function stop(): void
    {
        $this->isStopping = true;
    }
}
