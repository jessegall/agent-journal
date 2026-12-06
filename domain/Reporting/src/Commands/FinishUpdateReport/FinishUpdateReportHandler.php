<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\FinishUpdateReport;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Reporting\Commands\Support\ReportingCommandHandler;
use Domain\Reporting\Resolvers\ReporterRunResolver;
use Generator;

#[AtomicChildren('The run takes its report and its agent stops together.')]
final readonly class FinishUpdateReportHandler extends ReportingCommandHandler
{
    public function __construct(#[Resolver(lock: true)] private ReporterRunResolver $reporterRunResolver) {}

    /**
     * @return Generator<int, StopAgentCommand, mixed, null>
     */
    public function handle(FinishUpdateReportCommand $command): Generator
    {
        $run = $this->reporterRunResolver->runningOf($command->author)->optional()->resolve()->getOrElse(null);

        if ($run === null) {
            return null;
        }

        $run->fileReport($command->reportId);

        yield new StopAgentCommand($command->author->actorId());

        return null;
    }
}
