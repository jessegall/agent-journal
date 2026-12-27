<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DeleteDocument;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Models\Document;

#[Handles(DeleteDocumentCommand::class)]
final readonly class DeleteDocumentHandler extends CommandHandler
{
    /**
     * Deletes the document.
     */
    public function handle(DeleteDocumentCommand $command, Document $document): void
    {
        $document->delete();
    }
}
