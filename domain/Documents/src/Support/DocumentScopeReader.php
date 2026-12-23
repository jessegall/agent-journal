<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Domain\Documents\Data\DocumentChapterData;
use Domain\Documents\Data\DocumentReadingData;
use Domain\Documents\Data\ReadDocumentData;
use Domain\Documents\Enums\DocumentScope;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Support\Collection;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Parser\MarkdownParser;

/**
 * Reads the part of a document an agent needs: its abstract, its chapters, one chapter, some lines, all of it or
 * its revisions.
 */
final readonly class DocumentScopeReader
{
    /**
     * The line break.
     */
    private const string LINE_BREAK = "\n";

    /**
     * The document with the requested part.
     *
     * @param  DocumentResource  $document
     * @param  Collection<int, DocumentRevision>  $revisions
     * @param  ReadDocumentData  $data
     * @return DocumentReadingData
     */
    public function read(DocumentResource $document, Collection $revisions, ReadDocumentData $data): DocumentReadingData
    {
        $lines = $document->body->map(explode(self::LINE_BREAK, ?))->getOrElse([]);
        $lastLine = $data->toLine->getOrElse(count($lines));

        return match ($data->scope) {
            DocumentScope::Abstract => DocumentReadingData::ofAbstract($document, count($lines)),
            DocumentScope::Chapters => DocumentReadingData::ofChapters(
                $document,
                count($lines),
                self::chaptersOf($lines),
            ),
            DocumentScope::Chapter => self::chapterReadingOf($document, $lines, $data->chapter->get()),
            DocumentScope::Lines => self::linesReadingOf($document, $lines, $data->fromLine->get(), $lastLine),
            DocumentScope::Whole => self::wholeReadingOf($document, $lines),
            DocumentScope::Revisions => DocumentReadingData::ofRevisions($document, count($lines), $revisions),
        };
    }

    /**
     * The reading of the whole text; only the summary of a document nobody wrote a text in yet.
     *
     * @param  DocumentResource  $document
     * @param  list<string>  $lines
     * @return DocumentReadingData
     */
    private static function wholeReadingOf(DocumentResource $document, array $lines): DocumentReadingData
    {
        $lineCount = count($lines);

        if ($lineCount === 0) {
            return DocumentReadingData::ofAbstract($document, $lineCount);
        }

        return self::linesReadingOf($document, $lines, 1, $lineCount);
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
        $found = array_find(self::chaptersOf($lines), self::isNamed(?, $named));
        $chapter = $found ?? throw DocumentRefused::chapterMissing($document->number, $named);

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

        $requested = array_slice($lines, $fromLine - 1, $lastLine - $fromLine + 1);
        $text = implode(self::LINE_BREAK, $requested);

        return DocumentReadingData::ofLines($document, count($lines), $fromLine, $lastLine, $text);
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
            $following = array_slice($headings, $index + 1);

            $next = array_find(
                $following,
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
