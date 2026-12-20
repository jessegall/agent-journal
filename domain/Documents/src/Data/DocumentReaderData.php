<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Enums\Icon;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;

/**
 * A document as the reader beside its list shows it, built from the model.
 */
final class DocumentReaderData extends RecordReaderData
{
    /**
     * The document with its status, its abstract, its body, and the outline of its headings and its revisions beside it.
     */
    public static function fromDocument(Document $document): RecordReaderData
    {
        $lines = array_map(
            static fn (DocumentRevision $revision): ReaderLineData => $revision->toReaderLine(),
            $document->newestRevisions()->values()->all(),
        );

        return self::titled($document->title)
            ->withIcon(Icon::Documents)
            ->withMeta(__('documents.from_document.with_meta', ['number' => $document->number]))
            ->withSubtitleWhenSet($document->abstract)
            ->withMarkdownBodyWhenSet($document->body)
            ->withOutline(__('documents.reader_outline'))
            ->withFactSection(__('documents.reader_history'), $lines);
    }
}
