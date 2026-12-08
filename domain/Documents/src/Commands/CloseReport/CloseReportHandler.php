<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseReport;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\AddRecordSettlement\AddRecordSettlementCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Support\RecordChangeGuard;
use Generator;
use PhpOption\Option;

#[Atomic]

final readonly class CloseReportHandler extends DocumentCommandHandler
{
    /**
     * @param  ReportResolver<Report>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('lastSettlement'), Scoped(ReportResolver::WITH_REFERENCE, 'report')]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private RecordChangeGuard $changes,

    ) {}

    /**
     * @return Generator<int, AddRecordSettlementCommand, mixed, void>
     */
    public function handle(CloseReportCommand $command): Generator
    {
        $report = $this->report->resolve();

        $reason = trim($command->reason);
        $last = Option::fromValue($report->lastSettlement);

        $this->changes->requireChangeOf($report);

        if ($report->settle($reason, $last)) {
            yield new AddRecordSettlementCommand(parentType: Report::linkType(), parentId: $report->id, reason: $reason);
        }
    }
}
