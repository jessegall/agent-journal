<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Models\Document;

/**
 * A document's actions, in its list item's menu, built from the model.
 */
final class DocumentActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this document?';

    private const string DELETED = 'Document deleted.';

    /**
     * Deleting the document, once it is confirmed.
     */
    public static function fromDocument(Document $document): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteDocumentCommand::class,
            $document->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
