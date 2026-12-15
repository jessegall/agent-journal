<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DeleteDocument;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Jobs\CloseDocumentDock;
use Domain\Documents\Models\Document;
use Generator;

#[Handles(DeleteDocumentCommand::class)]
final readonly class DeleteDocumentHandler extends CommandHandler
{
    /**
     * Deletes the document and takes it out of every dock.
     */
    public function handle(DeleteDocumentCommand $command, Document $document): Generator
    {
        $document->delete();

        yield new CloseDocumentDock($command->documentId);
    }
}
