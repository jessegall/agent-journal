<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseReport;

use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Locked;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Support\RecordChangeGuard;
use Domain\Documents\Support\RecordSettler;

final readonly class CloseReportHandler extends DocumentCommandHandler
{
    /**
     * @param  ReportResolver<Report>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private RecordChangeGuard $changes,
        private RecordSettler $settling,

    ) {}

    public function handle(CloseReportCommand $command): void
    {
        $report = $this->report->forReference(RecordReference::idOrNumber($command->reportReference))->resolve();

        $this->changes->requireChangeOf($report);

        $this->settling->settle($report, $command->dispatchedBy(), $command->reason, null);
    }
}
