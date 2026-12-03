<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateReport;

use App\Records\Contracts\RecordLinker;
use App\Sessions\Contracts\SessionProvenance;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Report;
use Domain\Documents\Support\MarkdownCheck;
use Domain\Documents\Support\UploadStore;

final readonly class CreateReportHandler extends DocumentCommandHandler
{
    public function __construct(
        private RecordLinker $links,
        private SessionProvenance $provenance,
        private UploadStore $uploads,
    ) {}

    public function handle(CreateReportCommand $command): CreatedRecord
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
        $this->links->linkFrom($report, $command->relatedRecords);

        return new CreatedRecord($report->id, $report->number, 'report');
    }
}
