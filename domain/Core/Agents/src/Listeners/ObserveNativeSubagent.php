<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\NativeSubagentReported;
use Domain\Core\Agents\Commands\ObserveNativeSubagent\ObserveNativeSubagentCommand;

/**
 * Records a native child's start or stop that a run's driver reported.
 */
final readonly class ObserveNativeSubagent
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the observation of the reported child.
     */
    public function handle(NativeSubagentReported $event): void
    {
        $report = Some::create($event->report);

        $this->commands->dispatch(new ObserveNativeSubagentCommand($event->runId, $report));
    }
}
