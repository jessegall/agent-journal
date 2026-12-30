<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\ReportRunModel\ReportRunModelCommand;

/**
 * Keeps the model the driver of one run says it works on, once for each change.
 */
final class RunModelRecorder
{
    private string $newest = '';

    public function __construct(private readonly string $runId, private readonly CommandBus $commands) {}

    /**
     * Keeps the model on the run when it is another one than the driver named last.
     */
    public function record(string $model): void
    {
        if ($model === $this->newest) {
            return;
        }

        $this->newest = $model;

        $this->commands->dispatch(new ReportRunModelCommand($this->runId, $model));
    }
}
