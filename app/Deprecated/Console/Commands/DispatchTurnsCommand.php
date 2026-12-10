<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Agents\TurnDispatcher;
use Illuminate\Console\Command;

/**
 * @deprecated
 */
final class DispatchTurnsCommand extends Command
{
    protected $signature = 'agents:dispatch-turns';

    protected $description = 'Run the dispatcher: start each agent turn as soon as it is due, each in its own process';

    public function handle(TurnDispatcher $dispatcher): int
    {
        pcntl_async_signals(true);
        pcntl_signal(SIGTERM, fn () => $dispatcher->stop());
        pcntl_signal(SIGINT, fn () => $dispatcher->stop());

        $dispatcher->run();

        return self::SUCCESS;
    }
}
