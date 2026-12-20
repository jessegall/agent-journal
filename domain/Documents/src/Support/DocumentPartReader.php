<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Domain\Documents\Data\DocumentChapterData;
use Domain\Documents\Data\DocumentReadingData;
use Domain\Documents\Data\ReadDocumentData;
use Domain\Documents\Enums\DocumentPart;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Resources\DocumentResource;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Parser\MarkdownParser;

/**
 * Reads the part of a document an agent asks for: its abstract, its chapters, one chapter, some lines or all of it.
 */
final readonly class DocumentPartReader
{
    private const string LINE_BREAK = "\n";

    /**
     * The document with the part that was asked for.
     */
    public function read(DocumentResource $document, ReadDocumentData $data): DocumentReadingData
    {
        $lines = explode(self::LINE_BREAK, $document->body->getOrElse(''));

        return match ($data->part) {
            DocumentPart::Abstract => self::readingOf($document, $lines, ['abstract' => $document->abstract]),
            DocumentPart::Chapters => self::readingOf($document, $lines, [
                'abstract' => $document->abstract,
                'chapters' => self::chaptersOf($lines),
            ]),
            DocumentPart::Chapter => self::chapterReadingOf($document, $lines, $data->chapter->get()),
            DocumentPart::Lines => self::linesReadingOf(
                $document,
                $lines,
                $data->fromLine->get(),
                $data->toLine->getOrElse(count($lines)),
            ),
            DocumentPart::Whole => self::linesReadingOf($document, $lines, 1, count($lines)),
        };
    }

    /**
     * The reading of the chapter with the number or the heading; refused when the document has none.
     *
     * @param  DocumentResource  $document
     * @param  list<string>  $lines
     * @param  string  $named
     * @return DocumentReadingData
     */
    private static function chapterReadingOf(
        DocumentResource $document,
        array $lines,
        string $named,
    ): DocumentReadingData {
        $chapter = array_find(
            self::chaptersOf($lines),
            static fn (DocumentChapterData $chapter): bool => self::isNamed($chapter, $named),
        ) ?? throw DocumentRefused::chapterMissing($document->number, $named);

        return self::linesReadingOf($document, $lines, $chapter->fromLine, $chapter->toLine);
    }

    /**
     * The reading of the lines from the first to the last one; refused when the document ends before them.
     *
     * @param  DocumentResource  $document
     * @param  list<string>  $lines
     * @param  int  $fromLine
     * @param  int  $toLine
     * @return DocumentReadingData
     */
    private static function linesReadingOf(
        DocumentResource $document,
        array $lines,
        int $fromLine,
        int $toLine,
    ): DocumentReadingData {
        $lastLine = min($toLine, count($lines));

        if ($fromLine > $lastLine) {
            throw DocumentRefused::linesMissing($document->number, count($lines));
        }

        $asked = array_slice($lines, $fromLine - 1, $lastLine - $fromLine + 1);

        return self::readingOf($document, $lines, [
            'fromLine' => $fromLine,
            'toLine' => $lastLine,
            'text' => implode(self::LINE_BREAK, $asked),
        ]);
    }

    /**
     * The document's own facts with the part that was read.
     *
     * @param  DocumentResource  $document
     * @param  list<string>  $lines
     * @param  array<string, mixed>  $part
     * @return DocumentReadingData
     */
    private static function readingOf(DocumentResource $document, array $lines, array $part): DocumentReadingData
    {
        return DocumentReadingData::from([
            'document' => $document->number,
            'title' => $document->title,
            'status' => $document->status,
            'lineCount' => count($lines),
            ...$part,
        ]);
    }

    /**
     * Whether the chapter has this number or this heading.
     */
    private static function isNamed(DocumentChapterData $chapter, string $named): bool
    {
        $isHeading = mb_strtolower($chapter->heading) === mb_strtolower(trim($named));

        return $isHeading || (string) $chapter->chapter === $named;
    }

    /**
     * The chapters of a text in their order, each up to the next heading of its level or a higher one.
     *
     * @param  list<string>  $lines
     * @return list<DocumentChapterData>
     */
    private static function chaptersOf(array $lines): array
    {
        $headings = self::headingsOf($lines);
        $chapters = [];

        foreach ($headings as $index => $heading) {
            $next = array_find(
                array_slice($headings, $index + 1),
                static fn (Heading $later): bool => $later->getLevel() <= $heading->getLevel(),
            );

            $nextLine = $next?->getStartLine() ?? count($lines) + 1;

            $chapters[] = DocumentChapterData::from([
                'chapter' => $index + 1,
                'heading' => StringContainerHelper::getChildText($heading),
                'level' => $heading->getLevel(),
                'fromLine' => $heading->getStartLine(),
                'toLine' => $nextLine - 1,
            ]);
        }

        return $chapters;
    }

    /**
     * The headings of a text in their order; a line in a code block is none.
     *
     * @param  list<string>  $lines
     * @return list<Heading>
     */
    private static function headingsOf(array $lines): array
    {
        $environment = new Environment()->addExtension(new CommonMarkCoreExtension());
        $markdown = new MarkdownParser($environment)->parse(implode(self::LINE_BREAK, $lines));
        $headings = [];

        foreach ($markdown->iterator() as $node) {
            if ($node instanceof Heading) {
                $headings[] = $node;
            }
        }

        return $headings;
    }
}
