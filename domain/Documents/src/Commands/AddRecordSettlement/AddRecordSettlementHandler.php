<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\AddRecordSettlement;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RecordSettlement;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\ReportResolver;
use PhpOption\Option;

/**
 * Writes the settlement beside the record that took it, a document or a report, for its history.
 */
final readonly class AddRecordSettlementHandler extends DocumentCommandHandler
{
    /**
     * @param  DocumentResolver<Option<Document>>  $document
     * @param  ReportResolver<Option<Report>>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('parentId')]
        private DocumentResolver $document,

        #[Optional, Bind('parentId')]
        private ReportResolver $report,

    ) {}

    public function handle(AddRecordSettlementCommand $command): RecordSettlement
    {
        $report = $this->report->resolve();
        $document = $this->document->resolve();

        $parent = $document->orElse($report)->get();

        return $parent->createRecordSettlement(
            $command->parentType,
            $command->actor(),
            $command->reason,
            $command->revisionNumber,
        );
    }
}
