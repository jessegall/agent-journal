<?php

declare(strict_types=1);

namespace App\Engine\Shell\Console;

use App\Engine\Queue\RecordWorkerHeartbeat;
use App\Engine\Shell\Signals\SignalListener;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Sleep;
use Override;
use RedisException;

/**
 * Runs the signal listener until it is stopped, and connects again whenever the signals Redis was away.
 */
final class SignalListenerRunner extends Command
{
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
    public function handle(SignalListener $listener, RecordWorkerHeartbeat $heartbeat): int
    {
        $this->trap([SIGTERM, SIGINT], $this->stop(...));

        while (! $this->isStopping) {
            try {
                $this->listen($listener, $heartbeat);
            } catch (FileNotFoundException|RedisException $failure) {
                $this->error($failure->getMessage());

                $heartbeat->touch();

                Sleep::for(1)->second();
            }
        }

        return self::SUCCESS;
    }

    /**
     * Listens on one connection until the stop, and touches the heartbeat after each round.
     */
    private function listen(SignalListener $listener, RecordWorkerHeartbeat $heartbeat): void
    {
        $listener->connect();

        $this->info(__('core.engine.shell.console.signal_listener_runner.started'));

        while (! $this->isStopping) {
            $listener->listen();

            $heartbeat->touch();
        }
    }

    /**
     * Stops reading new signals.
     */
    private function stop(): void
    {
        $this->isStopping = true;
    }
}
