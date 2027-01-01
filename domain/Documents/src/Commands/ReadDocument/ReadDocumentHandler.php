<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\ReadDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Documents\Data\ReadDocumentData;
use Domain\Documents\Enums\DocumentScope;
use Domain\Documents\Events\ReportRead;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Support\DocumentScopeReader;
use Generator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

/**
 * Gives the requested part and keeps a link for an agent who receives it.
 */
#[Handles(ReadDocumentCommand::class)]
final readonly class ReadDocumentHandler extends CommandHandler
{
    public function __construct(private DocumentScopeReader $scopes, private AgentsApi $agents) {}

    /**
     * Reads the requested part of a published document and links it to the agent.
     */
    public function handle(ReadDocumentCommand $command, Document $document, Actor $actor): Generator
    {
        if ($document->isDraft()) {
            throw new ModelNotFoundException()->setModel(Document::class, [$command->documentId]);
        }

        $revision = $command->data->revision;
        $text = $revision->map($document->withTextOfRevision(...))->getOrElse($document);
        $number = $revision->getOrElse($document->newestRevisionNumber());

        $reading = $this->scopes
            ->read($text->asResource(), self::listedRevisions($document, $command->data), $command->data)
            ->ofRevision($number);

        $record = RecordReference::of($document);

        $this->agents->linkRecord($record, $actor->actorId());

        if ($document->isNamedInMessage() && $number === $document->newestRevisionNumber()) {
            foreach ($reading->fromLine as $fromLine) {
                yield new ReportRead($document->id, $actor->actorId(), $fromLine, $reading->toLine->get());
            }
        }

        return $reading;
    }

    /**
     * The revisions of the document for a reader that asks for their list; empty for any other.
     *
     * @param  Document  $document
     * @param  ReadDocumentData  $data
     * @return Collection<int, DocumentRevision>
     */
    private static function listedRevisions(Document $document, ReadDocumentData $data): Collection
    {
        if ($data->scope->isNot(DocumentScope::Revisions)) {
            return new Collection();
        }

        return $document->newestRevisions();
    }
}
