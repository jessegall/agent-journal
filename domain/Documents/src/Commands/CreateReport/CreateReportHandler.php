<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateReport;

use App\Bus\Attributes\AtomicChildren;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\LinkPublishedRecord\LinkPublishedRecordCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Report;
use Domain\Documents\Support\MarkdownCheck;
use Domain\Documents\Support\UploadStore;
use Generator;

/**
 * Files the report with its provenance, then links it to each record it is about, in one transaction: a target the
 * author may not read leaves no report.
 */
#[AtomicChildren('Publication includes the requested links.')]
final readonly class CreateReportHandler extends DocumentCommandHandler
{
    public function __construct(
        private SessionProvenance $provenance,
        private UploadStore $uploads,
    ) {}

    /**
     * @return Generator<int, LinkPublishedRecordCommand, null, CreatedRecord>
     */
    public function handle(CreateReportCommand $command): Generator
    {
        $actor = $command->dispatchedBy();
        $body = $this->uploads->bodyOf($command->body, $command->uploadId, UploadType::ReportBody);

        $publication = MarkdownCheck::publication($body);

        $report = Report::create(
            $command->title,
            $command->abstract,
            $publication,
            $actor,
            $command->owner(),
        );

        $this->provenance->record($report);
        $source = new RecordIdentity($report->getMorphClass(), $report->id);

        foreach (RecordIdentity::distinctInOrder($command->relatedRecords) as $target) {
            yield new LinkPublishedRecordCommand($source, $target);
        }

        return new CreatedRecord($report->id, $report->number, 'report');
    }
}
