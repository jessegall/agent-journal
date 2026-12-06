<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\FinishUpdateReport;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Support\Resolver\Attributes\Locked;
use Domain\Reporting\Commands\Support\ReportingCommandHandler;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\ReporterRunResolver;
use Generator;

#[AtomicChildren('The run takes its report and its agent stops together.')]
final readonly class FinishUpdateReportHandler extends ReportingCommandHandler
{
    /**
     * @param  ReporterRunResolver<ReporterRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ReporterRunResolver $run,

    ) {}

    /**
     * @return Generator<int, StopAgentCommand, mixed, null>
     */
    public function handle(FinishUpdateReportCommand $command): Generator
    {
        $found = $this->run->runningFor($command->author)->optional()->resolve();

        if ($found->isEmpty()) {
            return null;
        }

        $run = $found->get();

        $run->fileReport($command->reportId);

        yield new StopAgentCommand($command->author->actorId());

        return null;
    }
}
