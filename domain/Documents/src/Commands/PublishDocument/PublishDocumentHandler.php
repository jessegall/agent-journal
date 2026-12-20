<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\PublishDocument;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Jobs\DockNewDocument;
use Domain\Documents\Models\Document;
use Generator;

#[Handles(PublishDocumentCommand::class)]
final readonly class PublishDocumentHandler extends CommandHandler
{
    /**
     * Publishes the draft and docks it in the chat its writer works in.
     */
    public function handle(PublishDocumentCommand $command, Document $document): Generator
    {
        $document->publish();

        yield new DockNewDocument($command->documentId);

        return $document;
    }
}
