<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Core\Agents\Commands\ObserveNativeSubagent\ObserveNativeSubagentCommand;
use PhpOption\None;

/**
 * Marks the native children still running in a run as interrupted once the run ends.
 */
final readonly class InterruptNativeSubagents
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the observation of the ended run, without a report.
     */
    public function handle(DriverRunEnded $event): void
    {
        $this->commands->dispatch(new ObserveNativeSubagentCommand($event->runId, None::create()));
    }
}
