<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Http\Data\RecordReaderData;
use Domain\Documents\Http\DocumentAction;
use Domain\Documents\Models\Document;

/**
 * A document as the reader beside its list shows it, built from the model.
 */
final class DocumentReaderData extends RecordReaderData
{
    private const string READER_REVISION = 'Revision';

    private const string READER_HISTORY = 'History';

    /**
     * The document with its status, its abstract and its body.
     */
    public static function fromDocument(Document $document): RecordReaderData
    {
        $reader = self::titled($document->title)
            ->withMeta("Doc {$document->number}")
            ->withSubtitle($document->abstract)
            ->withState($document->status->label(), $document->status->tone())
            ->withMarkdownBody($document->body)
            ->withField(self::READER_REVISION, $document->latestRevisionNumber())
            ->withSection(self::READER_HISTORY, $document->revisionLines());

        $actions = DocumentAction::offeredFor($document->status);

        return array_reduce(
            $actions,
            static fn (
                RecordReaderData $reader,
                DocumentAction $action,
            ): RecordReaderData => self::withAction($document, $reader, $action),
            $reader,
        );
    }

    // ----------[ Scopes ]----------
    /**
     * The reader with one action of the document on it.
     */
    private static function withAction(
        Document $document,
        RecordReaderData $reader,
        DocumentAction $action,
    ): RecordReaderData {
        $resource = $document->asResource();

        return $action->addTo($reader, $resource);
    }
}
