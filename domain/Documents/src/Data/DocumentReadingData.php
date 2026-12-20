<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Resources\DocumentResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A document as an agent reads it: what it is, how long it is, and the part that was requested.
 */
final class DocumentReadingData extends JournalData
{
    /**
     * @param  int  $document  its number
     * @param  string  $title
     * @param  DocumentStatus  $status
     * @param  int  $lineCount
     * @param  Option<string>  $abstract
     * @param  Option<int>  $fromLine  the first line of the text
     * @param  Option<int>  $toLine  the last line of the text
     * @param  Option<string>  $text  the lines that were asked for
     * @param  list<DocumentChapterData>  $chapters  the chapters, when they were asked for
     */
    public function __construct(
        public readonly int $document,
        public readonly string $title,
        public readonly DocumentStatus $status,
        public readonly int $lineCount,
        public readonly Option $abstract,
        public readonly Option $fromLine,
        public readonly Option $toLine,
        public readonly Option $text,
        #[DataCollectionOf(DocumentChapterData::class)]
        public readonly array $chapters,
    ) {}

    /**
     * The summary of the document.
     */
    public static function ofAbstract(DocumentResource $document, int $lineCount): self
    {
        return self::of($document, $lineCount, ['abstract' => $document->abstract]);
    }

    /**
     * The summary of the document and its chapters.
     *
     * @param  DocumentResource  $document
     * @param  int  $lineCount
     * @param  list<DocumentChapterData>  $chapters
     * @return self
     */
    public static function ofChapters(DocumentResource $document, int $lineCount, array $chapters): self
    {
        return self::of($document, $lineCount, [
            'abstract' => $document->abstract,
            'chapters' => $chapters,
        ]);
    }

    /**
     * The lines of the document from the first to the last one.
     */
    public static function ofLines(
        DocumentResource $document,
        int $lineCount,
        int $fromLine,
        int $toLine,
        string $text,
    ): self {
        return self::of($document, $lineCount, [
            'fromLine' => $fromLine,
            'toLine' => $toLine,
            'text' => $text,
        ]);
    }

    /**
     * The facts of the document with what was read of it.
     *
     * @param  DocumentResource  $document
     * @param  int  $lineCount
     * @param  array<string, mixed>  $scope
     * @return self
     */
    private static function of(DocumentResource $document, int $lineCount, array $scope): self
    {
        return self::from([
            'document' => $document->number,
            'title' => $document->title,
            'status' => $document->status,
            'lineCount' => $lineCount,
            ...$scope,
        ]);
    }
}
