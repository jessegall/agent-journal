<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SaveDocumentDraft;

use App\Bus\Child;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\BodyReplacement;
use Domain\Documents\Dtos\DetailsChange;
use Generator;

/**
 * Changes the title and abstract, then replaces the body on the version the first edit made, in one transaction.
 */
final readonly class SaveDocumentDraftHandler extends DocumentCommandHandler
{
    /**
     * @return Generator<int, EditDocumentCommand|EditDocumentCommand, DraftReference, DraftReference>
     */
    public function handle(SaveDocumentDraftCommand $command): Generator
    {
        $saved = yield from Child::result(
            new EditDocumentCommand($command->draft, new DetailsChange($command->title, $command->abstract)),
        );

        return yield from Child::result(new EditDocumentCommand($saved->target(), new BodyReplacement($command->body)));
    }
}
