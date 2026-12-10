<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use App\Sessions\Commands\LinkSessionOrigin\LinkSessionOriginCommand;
use App\Sessions\Contracts\CurrentSession;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\ConsumeUpload\ConsumeUploadCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\Support\ResolvesUploads;
use Domain\Documents\Concerns\RecordsSessionOrigins;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\MarkdownValidator;
use Generator;

/**
 * Publishes the document with its first revision and the session it came from, then links it to each record it is about, in one
 * transaction: a target the author may not read leaves no document.
 *
 * @deprecated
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
     * @return Generator<int, ConsumeUploadCommand|LinkSessionOriginCommand|LinkRecordsCommand, null, CreatedRecord>
     */
    public function handle(CreateDocumentCommand $command): Generator
    {
        $actor = $command->actor();

        $body = $this->bodyOf($command->body, $command->uploadId);

        if ($command->uploadId !== null) {
            yield new ConsumeUploadCommand($command->uploadId, UploadType::DocumentBody);
        }

        $document = Document::create($actor, $command->owner());

        $this->publishInitialRevision($document, $command, $actor, $body);
        $document->assertHasCurrentRevision();

        $documentLinks = $this->sessionOriginLinksOf($document);
        $revisionLinks = $this->sessionOriginLinksOf($document->currentRevision);
        $links = [
            ...$documentLinks,
            ...$revisionLinks,
        ];

        foreach ($links as $link) {
            yield $link;
        }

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
}
