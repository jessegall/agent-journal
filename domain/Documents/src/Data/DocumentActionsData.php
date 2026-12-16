<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Http\DocumentAction;
use Domain\Documents\Http\DocumentFormFactory;
use Domain\Documents\Models\Document;

/**
 * A document's actions in its list item's menu and on its reader, built from the model.
 */
final class DocumentActionsData extends RecordActionsData
{
    /**
     * What the document's status allows, then deleting it.
     */
    public static function fromDocument(Document $document): self
    {
        $edit = DocumentFormFactory::edit($document->asResource());
        $action = DocumentAction::offeredFor($document->status);
        $values = ['status' => $action->status()];
        $move = PageActionData::ofCommand($action->label(), UpdateDocumentCommand::class, $document->id, $values);

        return self::of([])
            ->withPrimaryForm(DocumentFormFactory::EDIT, $edit)
            ->withAction($move)
            ->withAction(PageActionData::downloadOf(__('documents.actions.download'), $document))
            ->withDelete(DeleteDocumentCommand::class, $document->id, __('documents.actions.delete_question'), __('documents.actions.deleted'));
    }
}
