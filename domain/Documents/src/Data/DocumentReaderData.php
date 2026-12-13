<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Http\Data\RecordReaderData;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;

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
        $newest = $document->firstNewestRevision();
        $number = $newest->map(static fn (DocumentRevision $revision): string => (string) $revision->number)->getOrElse('0');
        $lines = $document->allNewestRevisions()->map->toReaderLine()->values()->all();

        return self::titled($document->title)
            ->withMeta(__('documents.from_document.with_meta', ['number' => $document->number]))
            ->withSubtitle($document->abstract)
            ->withState($document->status->label(), $document->status->tone())
            ->withMarkdownBody($document->body)
            ->withField(self::READER_REVISION, $number)
            ->withSection(self::READER_HISTORY, $lines);
    }
}
