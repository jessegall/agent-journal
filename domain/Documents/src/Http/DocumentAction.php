<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\CreationFieldType;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Resources\DocumentResource;

/**
 * An action of a document's reader: Edit its text, Settle it once it needs nothing more, or Reopen it.
 */
enum DocumentAction: string
{
    case Edit = 'edit';
    case Settle = 'settle';
    case Reopen = 'reopen';

    /**
     * The actions a document in this status offers, the leading one first.
     *
     * @return list<self>
     */
    public static function offeredFor(DocumentStatus $status): array
    {
        return match ($status) {
            DocumentStatus::Open => [
                self::Edit,
                self::Settle,
            ],
            DocumentStatus::Settled => [
                self::Edit,
                self::Reopen,
            ],
        };
    }

    /**
     * The reader with this action on it, opening its form for the document.
     */
    public function addTo(RecordReaderData $reader, DocumentResource $document): RecordReaderData
    {
        $form = $this->formFor($document);

        return match ($this) {
            self::Edit => $reader->withPrimaryFormAction($this->label(), $form),
            self::Settle, self::Reopen => $reader->withSecondaryFormAction($this->label(), $form),
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Edit => 'Edit',
            self::Settle => 'Settle',
            self::Reopen => 'Reopen',
        };
    }

    /**
     * The form the action opens: the document's fields to edit, or nothing to ask.
     */
    private function formFor(DocumentResource $document): CreationFormData
    {
        $title = "{$this->label()} doc {$document->number}";
        $url = $this->url($document->id);

        return match ($this) {
            self::Edit => CreationFormData::of('documents.edit', $title, self::fieldsOf($document), 'Save', $url),
            self::Settle, self::Reopen => CreationFormData::of("documents.{$this->value}", $title, [], $this->label(), $url),
        };
    }

    /**
     * Where the action's form posts: the document, with the status it moves to.
     */
    private function url(string $documentId): string
    {
        return match ($this) {
            self::Edit => ReaderActionAddress::of(UpdateDocumentCommand::class, $documentId),
            self::Settle => ReaderActionAddress::of(UpdateDocumentCommand::class, $documentId, ['status' => DocumentStatus::Settled]),
            self::Reopen => ReaderActionAddress::of(UpdateDocumentCommand::class, $documentId, ['status' => DocumentStatus::Open]),
        };
    }

    /**
     * The fields of the edit form, filled with the document as it is.
     *
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(DocumentResource $document): array
    {
        return [
            CreationFieldData::from([
                'name' => 'title',
                'label' => 'Title',
                'type' => CreationFieldType::Text,
                'placeholder' => 'What it is about',
                'value' => $document->title,
            ]),
            CreationFieldData::from([
                'name' => 'abstract',
                'label' => 'Abstract',
                'type' => CreationFieldType::Text,
                'placeholder' => 'One line',
                'value' => $document->abstract,
            ]),
            CreationFieldData::from([
                'name' => 'body',
                'label' => 'Text',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'Markdown',
                'value' => $document->body,
            ]),
        ];
    }
}
