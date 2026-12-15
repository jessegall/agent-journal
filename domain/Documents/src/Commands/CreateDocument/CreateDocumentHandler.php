<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Jobs\DockNewDocument;
use Domain\Documents\Models\Document;
use Generator;

#[Handles(CreateDocumentCommand::class)]
final readonly class CreateDocumentHandler extends CommandHandler
{
    /**
     * Creates the document with the next number and docks it in the chat its writer works in.
     */
    public function handle(Actor $actor, CreateDocumentData $data): Generator
    {
        $document = Document::create($actor, $data);

        yield new DockNewDocument($document->id);

        return $document;
    }
}
