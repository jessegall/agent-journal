<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Records\Contracts\RecordLinker;
use App\Sessions\Contracts\SessionProvenance;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Support\MarkdownCheck;
use Domain\Documents\Support\UploadStore;
use Domain\Documents\Values\CreatedRecord;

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

        $document->startWith(DocumentRevision::create(
            $document,
            trim($command->title),
            trim($command->abstract),
            MarkdownCheck::publication($body)->text,
            $actor->actorType(),
            $actor->actorId(),
        ));

        $this->provenance->record($document);
        $this->provenance->record(DocumentRevision::findCurrentOf($document));
        $this->links->linkFrom($document, $command->relatedRecords);

        return new CreatedRecord($document->id, $document->number, 'doc');
    }
}
