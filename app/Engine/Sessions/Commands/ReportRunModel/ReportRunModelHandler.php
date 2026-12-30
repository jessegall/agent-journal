<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReportRunModel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(ReportRunModelCommand::class)]
final readonly class ReportRunModelHandler extends CommandHandler
{
    /**
     * Keeps the model on the run.
     */
    public function handle(ReportRunModelCommand $command, DriverRun $run): DriverRun
    {
        $run->reportModel($command->model);

        return $run;
    }
}
