<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Data\DraftTarget;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Repositories\Support\DraftReader;
use Domain\Documents\Support\DraftEditor;
use Generator;

final readonly class RecoverDraftHandler extends DocumentCommandHandler
{
    public function __construct(
        private DraftReader $drafts,
        private DraftEditor $edits,
    ) {}

    /**
     * @return Generator<int, OpenDocumentCommand, mixed, DraftReference>
     */
    public function handle(RecoverDraftCommand $command): Generator
    {
        $draft = $this->drafts->requireReadable($command->draftId);
        $document = Document::findLockedForEditing($draft->document_id);
        $open = DocumentDraft::query()->ofDocument($document->id)->first();

        if ($open !== null) {
            throw DraftHeld::byOther($open->holderLabel);
        }

        $opened = yield new OpenDocumentCommand($document->id, $command->expectedRevision);
        $target = new DraftTarget($document->id, $opened->token, $opened->version);

        return $this->edits->saveEdit($target, fn () => $draft->workingText);
    }
}
