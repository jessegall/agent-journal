<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\ReportRunModel\ReportRunModelCommand;

/**
 * Keeps the model the driver of one run says it works on, once for each change.
 */
final class RunModelRecorder
{
    /**
     * @param  string  $runId
     * @param  CommandBus  $commands
     * @param  Option<string>  $newest  the model the driver named last
     */
    public function __construct(
        private readonly string $runId,
        private readonly CommandBus $commands,
        private Option $newest = new None(),
    ) {}

    /**
     * Keeps the model on the run when it is another one than the driver named last.
     */
    public function record(string $model): void
    {
        if ($this->newest->select($model)->isDefined()) {
            return;
        }

        $this->newest = new Some($model);

        $this->commands->dispatch(new ReportRunModelCommand($this->runId, $model));
    }
}
