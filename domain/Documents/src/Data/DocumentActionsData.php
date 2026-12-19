<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Http\DocumentAction;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;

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
        $edit = self::edit($document->asResource());
        $action = DocumentAction::offeredFor($document->status);
        $values = ['status' => $action->status()];
        $move = PageActionData::ofCommand($action->label(), UpdateDocumentCommand::class, $document->id, $values);

        return self::of([])
            ->withPrimaryForm(__('documents.actions.edit'), $edit)
            ->withAction($move)
            ->withAction(PageActionData::downloadOf(__('documents.actions.download'), $document))
            ->withDelete(DeleteDocumentCommand::class, $document->id, __('documents.actions.delete_question'), __('documents.actions.deleted'));
    }

    /**
     * The form that edits the document, filled with it as it is.
     */
    private static function edit(DocumentResource $document): CreationFormData
    {
        $address = ReaderActionAddress::of(UpdateDocumentCommand::class, $document->id);
        $title = __('documents.form.edit.title', ['number' => $document->number]);

        return CreationFormData::of(DialogReferenceData::to(UpdateDocumentCommand::class), $title, self::fieldsOf($document), __('documents.form.edit.submit'), $address);
    }

    /**
     * The fields of the edit form, filled with the document as it is.
     *
     * @param  DocumentResource  $document
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(DocumentResource $document): array
    {
        return [
            CreationFieldData::text('title', __('documents.form.fields_of.label.title'), __('documents.form.fields_of.placeholder.what_it_is'), Option::fromValue($document->title)),
            CreationFieldData::text('abstract', __('documents.form.fields_of.label.abstract'), __('documents.form.fields_of.placeholder.one_line'), $document->abstract),
            CreationFieldData::markdown('body', __('documents.form.fields_of.label.text'), __('documents.form.fields_of.placeholder.markdown'), $document->body),
        ];
    }
}
