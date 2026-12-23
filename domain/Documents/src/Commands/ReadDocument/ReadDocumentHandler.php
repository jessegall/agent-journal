<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\ReadDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Documents\Data\DocumentReadingData;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\DocumentScopeReader;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Gives the requested part and keeps a link for an agent who receives it. */
#[Handles(ReadDocumentCommand::class)]
final readonly class ReadDocumentHandler extends CommandHandler
{
    public function __construct(private DocumentScopeReader $scopes, private AgentsApi $agents) {}

    /** Reads the requested part of a published document and links it to the agent. */
    public function handle(ReadDocumentCommand $command, Document $document, Actor $actor): DocumentReadingData
    {
        if ($document->isDraft()) {
            throw new ModelNotFoundException()->setModel(Document::class, [$command->documentId]);
        }

        $reading = $this->scopes->read($document->asResource(), $command->data);
        $record = RecordReference::of($document);

        $this->agents->linkRecord($record, $actor->actorId());

        return $reading;
    }
}
