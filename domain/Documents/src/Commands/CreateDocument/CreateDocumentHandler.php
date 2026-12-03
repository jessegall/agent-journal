<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Records\Contracts\RecordLinker;
use App\Sessions\Contracts\SessionProvenance;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Support\MarkdownCheck;
use Domain\Documents\Support\UploadStore;

final readonly class CreateDocumentHandler extends DocumentCommandHandler
{
    public function __construct(
        private RecordLinker $links,
        private SessionProvenance $provenance,
        private UploadStore $uploads,
    ) {}

    public function handle(CreateDocumentCommand $command): CreatedRecord
    {
        $actor = $command->dispatchedBy();
        $body = $this->uploads->bodyOf($command->body, $command->uploadId, UploadType::DocumentBody);
        $document = Document::create($actor, $command->owner());

        $title = trim($command->title);
        $abstract = trim($command->abstract);

        $publishedBody = MarkdownCheck::publication($body)->text;

        $documentRevision = DocumentRevision::create(
            $document,
            $title,
            $abstract,
            $publishedBody,
            $actor->actorType(),
            $actor->actorId(),
        );

        $document->startWith($documentRevision);

        $this->provenance->record($document);
        $this->provenance->record(DocumentRevision::findCurrentOf($document));
        $this->links->linkFrom($document, $command->relatedRecords);

        return new CreatedRecord($document->id, $document->number, 'doc');
    }
}
