<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RestoreDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;

#[Handles(RestoreDocumentCommand::class)]
final readonly class RestoreDocumentHandler extends CommandHandler
{
    /**
     * Restores the text of the revision.
     */
    public function handle(Document $document, DocumentRevision $revision, Actor $actor): Document
    {
        $document->restore($actor, $revision);

        return $document;
    }
}
