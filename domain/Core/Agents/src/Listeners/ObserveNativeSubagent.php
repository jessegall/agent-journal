<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Commands\ObserveNativeSubagent\ObserveNativeSubagentCommand;

/**
 * Records a native child's start or stop that a run's hook call reported.
 */
final readonly class ObserveNativeSubagent
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the observation of the child the call reported; nothing for a call that reported none.
     */
    public function handle(HookCalled $event): void
    {
        foreach ($event->nativeSubagent as $report) {
            $this->commands->dispatch(new ObserveNativeSubagentCommand($event->runId, Some::create($report)));
        }
    }
}
