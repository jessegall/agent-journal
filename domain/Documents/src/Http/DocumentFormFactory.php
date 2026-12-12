<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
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
        $title = "Edit doc {$document->number}";

        return CreationFormData::of('documents.edit', $title, self::fieldsOf($document), 'Save', $address);
    }

    /**
     * The fields of the edit form, filled with the document as it is.
     *
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(DocumentResource $document): array
    {
        return [
            CreationFieldData::text('title', 'Title', 'What it is about', $document->title),
            CreationFieldData::text('abstract', 'Abstract', 'One line', $document->abstract),
            CreationFieldData::multiline('body', 'Text', 'Markdown', $document->body),
        ];
    }
}
