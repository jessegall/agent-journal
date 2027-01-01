<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\UpdateDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\ReportAnnouncer;
use Generator;

#[Handles(UpdateDocumentCommand::class)]
final readonly class UpdateDocumentHandler extends CommandHandler
{
    public function __construct(private ReportAnnouncer $announcer) {}

    /**
     * Updates the document with the given changes.
     */
    public function handle(
        UpdateDocumentCommand $command,
        Document $document,
        Actor $actor,
        UpdateDocumentData $data,
    ): Generator {
        $document->updateWith($actor, $data, $command->isNewRevision);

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
