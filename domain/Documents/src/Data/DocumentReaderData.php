<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Options\Option;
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

        return self::ofWords($document->number, $document->title, $document->abstract, $document->body)
            ->withFactSection(__('documents.reader_history'), $lines);
    }

    /**
     * What the document says: its number, its title, its abstract, its body and the outline of its headings.
     *
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $abstract
     * @param  Option<string>  $body
     * @return RecordReaderData
     */
    public static function ofWords(int $number, string $title, Option $abstract, Option $body): RecordReaderData
    {
        return self::titled($title)
            ->withIcon(Icon::Documents)
            ->withMeta(__('documents.from_document.with_meta', ['number' => $number]))
            ->withSubtitleWhenSet($abstract)
            ->withMarkdownBodyWhenSet($body)
            ->withOutline(__('documents.reader_outline'));
    }
}
