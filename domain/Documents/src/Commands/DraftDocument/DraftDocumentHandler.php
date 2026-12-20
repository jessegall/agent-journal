<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DraftDocument;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Documents\Models\Document;

#[Handles(DraftDocumentCommand::class)]
final readonly class DraftDocumentHandler extends CommandHandler
{
    /**
     * Gives the actor's empty draft, the one they left when there is one.
     */
    public function handle(Actor $actor): Document
    {
        return Document::draft($actor);
    }
}
