<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Support\Collection;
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
     * @param  int  $revision  the number of the revision that was read
     * @param  Option<string>  $abstract
     * @param  Option<int>  $fromLine  the first line of the text
     * @param  Option<int>  $toLine  the last line of the text
     * @param  Option<string>  $text  the lines that were asked for
     * @param  list<DocumentChapterData>  $chapters  the chapters, when they were asked for
     * @param  list<DocumentRevisionLineData>  $revisions  the revisions, the newest first, when they were asked for
     */
    public function __construct(
        public readonly int $document,
        public readonly string $title,
        public readonly DocumentStatus $status,
        public readonly int $lineCount,
        public readonly int $revision,
        public readonly Option $abstract,
        public readonly Option $fromLine,
        public readonly Option $toLine,
        public readonly Option $text,
        #[DataCollectionOf(DocumentChapterData::class)]
        public readonly array $chapters,
        #[DataCollectionOf(DocumentRevisionLineData::class)]
        public readonly array $revisions,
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
     * The same reading, naming the revision it was read of.
     */
    public function ofRevision(int $number): self
    {
        return clone ($this, ['revision' => $number]);
    }

    /**
     * The summary of the document and its newest revisions.
     *
     * @param  DocumentResource  $document
     * @param  int  $lineCount
     * @param  Collection<int, DocumentRevision>  $revisions
     * @return self
     */
    public static function ofRevisions(DocumentResource $document, int $lineCount, Collection $revisions): self
    {
        return self::of($document, $lineCount, [
            'abstract' => $document->abstract,
            'revisions' => $revisions,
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
            'revision' => 0,
            ...$scope,
        ]);
    }
}
