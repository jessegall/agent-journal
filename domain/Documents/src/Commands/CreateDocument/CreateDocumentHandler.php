<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;

#[Handles(CreateDocumentCommand::class)]
final readonly class CreateDocumentHandler extends CommandHandler
{
    /**
     * Creates the document with the next number.
     */
    public function handle(Actor $actor, CreateDocumentData $data): Document
    {
        return Document::create($actor, $data);
    }
}
