<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\FinishUpdateReport;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\AtomicChildren;
use Domain\Reporting\Commands\Support\ReportingCommandHandler;
use Domain\Reporting\Models\ReporterRun;
use Generator;

#[AtomicChildren('The run takes its report and its agent stops together.')]
final readonly class FinishUpdateReportHandler extends ReportingCommandHandler
{
    /**
     * @return Generator<int, StopAgentCommand, mixed, null>
     */
    public function handle(FinishUpdateReportCommand $command): Generator
    {
        $run = ReporterRun::findLockedRunningOf($command->author);

        if ($run === null) {
            return null;
        }

        $run->fileReport($command->reportId);

        yield new StopAgentCommand($command->author->actorId());

        return null;
    }
}
