<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Bus\Attributes\AtomicChildren;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\LinkPublishedRecord\LinkPublishedRecordCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Support\MarkdownCheck;
use Domain\Documents\Support\UploadStore;
use Generator;

/**
 * Publishes the document with its first revision and provenance, then links it to each record it is about, in one
 * transaction: a target the author may not read leaves no document.
 */
#[AtomicChildren('Publication includes the requested links.')]
final readonly class CreateDocumentHandler extends DocumentCommandHandler
{
    public function __construct(
        private SessionProvenance $provenance,
        private UploadStore $uploads,
    ) {}

    /**
     * @return Generator<int, LinkPublishedRecordCommand, null, CreatedRecord>
     */
    public function handle(CreateDocumentCommand $command): Generator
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
        $source = new RecordIdentity($document->getMorphClass(), $document->id);

        foreach (RecordIdentity::distinctInOrder($command->relatedRecords) as $target) {
            yield new LinkPublishedRecordCommand($source, $target);
        }

        return new CreatedRecord($document->id, $document->number, 'doc');
    }
}
