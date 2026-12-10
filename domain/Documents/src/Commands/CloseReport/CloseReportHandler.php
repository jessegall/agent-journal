<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseReport;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Commands\AddRecordSettlement\AddRecordSettlementCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
#[Atomic]

final readonly class CloseReportHandler extends DocumentCommandHandler
{
    /**
     * @param  ReportResolver<Report>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('lastSettlement')]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------


    ) {}

    /**
     * @return Generator<int, AddRecordSettlementCommand, mixed, void>
     */
    public function handle(CloseReportCommand $command): Generator
    {
        $report = $this->report->withReference($command->report())->resolve();

        $reason = trim($command->reason);
        $last = Option::fromValue($report->lastSettlement);


        if ($report->settle($reason, $last)) {
            yield new AddRecordSettlementCommand($report->id, Report::linkType(), $reason);
        }
    }
}
