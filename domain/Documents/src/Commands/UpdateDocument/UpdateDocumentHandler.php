<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\UpdateDocument;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Models\Document;

#[Handles(UpdateDocumentCommand::class)]
final readonly class UpdateDocumentHandler extends CommandHandler
{
    /**
     * Updates the document with the given changes.
     */
    public function handle(Document $document, UpdateDocumentData $data): Document
    {
        $document->updateWith($data);

        return $document;
    }
}
