<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SaveDocumentDraft;

use App\Bus\Child;
use Domain\Documents\Commands\ChangeDocumentDetails\ChangeDocumentDetailsCommand;
use Domain\Documents\Commands\ReplaceDocumentBody\ReplaceDocumentBodyCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Generator;

/**
 * Changes the title and abstract, then replaces the body on the version the first edit made, in one transaction.
 */
final readonly class SaveDocumentDraftHandler extends DocumentCommandHandler
{
    /**
     * @return Generator<int, ChangeDocumentDetailsCommand|ReplaceDocumentBodyCommand, DraftReference, DraftReference>
     */
    public function handle(SaveDocumentDraftCommand $command): Generator
    {
        $saved = (yield from Child::run(new ChangeDocumentDetailsCommand($command->draft, $command->title, $command->abstract)))->get();

        return (yield from Child::run(new ReplaceDocumentBodyCommand($saved->target(), $command->body)))->get();
    }
}
