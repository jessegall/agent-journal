<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RestoreDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Support\ReportAnnouncer;
use Generator;

#[Handles(RestoreDocumentCommand::class)]
final readonly class RestoreDocumentHandler extends CommandHandler
{
    public function __construct(private ReportAnnouncer $announcer) {}

    /**
     * Restores the text of the revision.
     */
    public function handle(Document $document, DocumentRevision $revision, Actor $actor): Generator
    {
        $document->restore($actor, $revision);

        if ($document->wasChanged('body')) {
            yield from $this->announcer->dueOf(
                $document->asResource(),
                $document->lineCount(),
                new Some($actor->actorId()),
            );
        }

        return $document;
    }
}
