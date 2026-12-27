<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Sessions\Commands\RecordToolFailure\RecordToolFailureCommand;

/**
 * Keeps the failed tools the driver of one run reports.
 */
final readonly class FailedToolRecorder
{
    public function __construct(private string $runId, private CommandBus $commands) {}

    /**
     * Keeps the failure on the run.
     */
    public function record(ToolFailure $failure): void
    {
        $this->commands->dispatch(new RecordToolFailureCommand($this->runId, $failure));
    }
}
