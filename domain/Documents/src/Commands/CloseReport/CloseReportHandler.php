<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseReport;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Support\RecordChangeGuard;
use Domain\Documents\Support\RecordSettler;

// ----------[ Scopes ]----------

#[Scoped(Report::class, new PredicateScope('withReference', new Bind('report')))]

final readonly class CloseReportHandler extends DocumentCommandHandler
{
    /**
     * @param  ReportResolver<Report>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private RecordChangeGuard $changes,
        private RecordSettler $settling,

    ) {}

    public function handle(CloseReportCommand $command): void
    {
        $report = $this->report->resolve();

        $this->changes->requireChangeOf($report);

        $this->settling->settle($report, $command->actor(), $command->reason, null);
    }
}
