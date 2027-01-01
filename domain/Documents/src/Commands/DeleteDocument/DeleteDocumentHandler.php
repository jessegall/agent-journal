<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DeleteDocument;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\ReportAnnouncer;
use Generator;

#[Handles(DeleteDocumentCommand::class)]
final readonly class DeleteDocumentHandler extends CommandHandler
{
    public function __construct(private ReportAnnouncer $announcer) {}

    /**
     * Deletes the document.
     */
    public function handle(Document $document): Generator
    {
        $document->delete();

        yield from $this->announcer->dueOf($document->asResource(), 0);
    }
}
