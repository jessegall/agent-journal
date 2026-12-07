<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Support\MarkdownText;
use Domain\Documents\Data\DocumentBlockData;
use Domain\Documents\Enums\DocumentBlockType;

/**
 * A document's Markdown read into the blocks the reader draws: a code block is one block with its markers, a
 * line starting with one to three # is a heading, a line starting with "- " a list item, and any other line that is
 * not blank a paragraph. Each block keeps the lines it was read from.
 */
final readonly class MarkdownBlockParser
{
    private const string CODE_BLOCK_MARKER = '```';

    /**
     * @return list<DocumentBlockData>
     */
    public static function of(string $body): array
    {
        $lines = explode("\n", $body);

        return self::blocksOf($lines);
    }

    /**
     * The index of the line that closes the code block opened at the given line, or the last line when none closes it.
     *
     * @param  list<string>  $lines
     */
    private static function codeBlockEnd(array $lines, int $opening): int
    {
        for ($index = $opening + 1; $index < count($lines); $index++) {
            if (self::opensCodeBlock($lines[$index])) {
                return $index;
            }
        }

        return count($lines) - 1;
    }

    private static function lineBlock(string $line, int $number): DocumentBlockData
    {
        $hasHeading = preg_match('/^#{1,3} (.*)$/', $line, $heading) === 1;

        if ($hasHeading) {
            return self::inlineBlock(DocumentBlockType::Heading, $heading[1], $number);
        }

        if (self::isListItem($line)) {
            return self::inlineBlock(DocumentBlockType::Item, substr($line, 2), $number);
        }

        return self::inlineBlock(DocumentBlockType::Paragraph, $line, $number);
    }

    private static function inlineBlock(DocumentBlockType $type, string $text, int $number): DocumentBlockData
    {
        return new DocumentBlockData($type, $text, MarkdownText::inlineHtmlOf($text), $number, $number);
    }

    /**
     * @param  list<string>  $lines
     * @return list<DocumentBlockData>
     */
    private static function blocksOf(array $lines): array
    {
        $blocks = [];
        $index = 0;

        while ($index < count($lines)) {
            $line = $lines[$index];

            if (self::opensCodeBlock($line)) {
                $end = self::codeBlockEnd($lines, $index);
                $length = max(0, $end - $index - 1);
                $codeLines = array_slice($lines, $index + 1, $length);
                $code = implode("\n", $codeLines);
                $blocks[] = new DocumentBlockData(DocumentBlockType::Code, $code, e($code), $index + 1, $end + 1);
                $index = $end + 1;

                continue;
            }

            if (self::hasContent($line)) {
                $blocks[] = self::lineBlock($line, $index + 1);
            }

            $index++;
        }

        return $blocks;
    }

    private static function isListItem(string $line): bool
    {
        return str_starts_with($line, '- ');
    }

    private static function opensCodeBlock(string $line): bool
    {
        return str_starts_with($line, self::CODE_BLOCK_MARKER);
    }

    private static function hasContent(string $line): bool
    {
        return trim($line) !== '';
    }
}
