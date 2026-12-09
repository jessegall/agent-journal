<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateReport;

use App\Bus\Attributes\Atomic;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use App\Sessions\Concerns\RecordsSessionOrigins;
use App\Sessions\Contracts\CurrentSession;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\Support\ResolvesUploads;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Report;
use Domain\Documents\Support\MarkdownValidator;
use Generator;

/**
 * Files the report with its provenance, then links it to each record it is about, in one transaction: a target the
 * author may not read leaves no report.
 */
#[Atomic]
final readonly class CreateReportHandler extends DocumentCommandHandler
{
    use RecordsSessionOrigins;
    use ResolvesUploads;

    public function __construct(
        private CurrentSession $currentSession,
    ) {}

    /**
     * @return Generator<int, LinkRecordsCommand, null, CreatedRecord>
     */
    public function handle(CreateReportCommand $command): Generator
    {
        $actor = $command->actor();

        $body = $this->bodyOf($command->body, $command->uploadId, UploadType::ReportBody);
        $publication = MarkdownValidator::publication($body);
        $report = Report::create(
            $command->title,
            $command->abstract,
            $publication,
            $actor,
            $command->owner(),
        );

        $this->recordSessionOrigin($report);

        $source = RecordIdentity::of($report);

        foreach (RecordIdentity::distinctInOrder($command->relatedRecords) as $target) {
            yield new LinkRecordsCommand(new RecordPair($source, $target));
        }

        return new CreatedRecord($source->id, $report->number, 'report');
    }
}
