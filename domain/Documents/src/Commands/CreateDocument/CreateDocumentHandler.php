<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\CurrentRun;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Jobs\DockNewDocument;
use Domain\Documents\Jobs\MarkNewDocument;
use Domain\Documents\Models\Document;
use Generator;

#[Handles(CreateDocumentCommand::class)]
final readonly class CreateDocumentHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Creates the document with the next number, and docks and marks it in the chat its writer works in.
     */
    public function handle(Actor $actor, CreateDocumentData $data): Generator
    {
        $document = Document::create($actor, DocumentType::Document, $data);

        // The line first: a record with a line that opens it gets no second entry when it docks.
        yield new MarkNewDocument($document->id, $this->run->origin());
        yield new DockNewDocument($document->id);

        return $document;
    }
}
