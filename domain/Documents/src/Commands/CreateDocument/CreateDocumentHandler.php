<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Actors\ActorReference;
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
use Domain\Documents\Models\Document;
use Domain\Documents\Support\MarkdownValidator;
use Generator;

/**
 * Publishes the document with its first revision and provenance, then links it to each record it is about, in one
 * transaction: a target the author may not read leaves no document.
 */
#[Atomic]
final readonly class CreateDocumentHandler extends DocumentCommandHandler
{
    use RecordsSessionOrigins;
    use ResolvesUploads;

    public function __construct(
        private CurrentSession $currentSession,
    ) {}

    /**
     * @return Generator<int, LinkRecordsCommand, null, CreatedRecord>
     */
    public function handle(CreateDocumentCommand $command): Generator
    {
        $actor = $command->actor();

        $body = $this->bodyOf($command->body, $command->uploadId, UploadType::DocumentBody);
        $document = Document::create($actor, $command->owner());

        $this->publishInitialRevision($document, $command, $actor, $body);
        $this->recordProvenance($document);

        $source = RecordIdentity::of($document);

        foreach (RecordIdentity::distinctInOrder($command->relatedRecords) as $target) {
            yield new LinkRecordsCommand(new RecordPair($source, $target));
        }

        return new CreatedRecord($source->id, $document->number, 'doc');
    }

    private function publishInitialRevision(
        Document $document,
        CreateDocumentCommand $command,
        ActorReference $actor,
        string $body,
    ): void {
        $title = trim($command->title);
        $abstract = trim($command->abstract);

        $publishedBody = MarkdownValidator::publication($body)->text;

        $documentRevision = $document->createDocumentRevision($title,
            $abstract,
            $publishedBody,
            $actor->actorType(),
            $actor->actorId());

        $document->startWith($documentRevision);
    }

    private function recordProvenance(Document $document): void
    {
        $this->recordSessionOrigin($document);
        $document->assertHasCurrentRevision();
        $revision = $document->currentRevision;
        $this->recordSessionOrigin($revision);
    }
}
