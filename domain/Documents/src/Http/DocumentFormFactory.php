<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Resources\DocumentResource;

/**
 * The forms a document's actions open.
 */
final readonly class DocumentFormFactory
{
    /**
     * The word on the Edit button.
     */
    public const string EDIT = 'Edit';

    /**
     * The form that edits the document, filled with it as it is.
     */
    public static function edit(DocumentResource $document): CreationFormData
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
