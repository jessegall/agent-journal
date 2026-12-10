<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Skills\Exceptions\MarkdownInvalid;
use App\Support\MarkdownText;
use Domain\Documents\Exceptions\DraftMarkdownInvalid;
use PhpOption\Option;

/**
 * Checks a draft's Markdown before it is published: a code block left open, a table row with the wrong number of cells or a
 * table without its line of dashes refuses the draft with the lines to fix.
 *
 * @deprecated
 */
final class MarkdownValidator
{
    /**
     * @throws DraftMarkdownInvalid
     */
    public static function publication(string $text): MarkdownText
    {
        try {
            $body = MarkdownText::body($text);
        } catch (MarkdownInvalid $markdownIssue) {
            throw DraftMarkdownInvalid::fromBody($markdownIssue);
        }

        $problems = self::problemLines(explode("\n", $body->text));

        if (self::hasProblems($problems)) {
            throw DraftMarkdownInvalid::onLines($problems);
        }

        return $body;
    }

    /**
     * @param  list<string>  $lines
     * @return list<int>
     */
    private static function problemLines(array $lines): array
    {
        $problems = [];
        $codeBlockMarker = '';
        $headingLevel = 0;
        $columns = 0;

        foreach ($lines as $index => $line) {
            if (self::hasCodeBlockMarker($codeBlockMarker)) {
                if (self::closesCodeBlock($line, $codeBlockMarker)) {
                    $codeBlockMarker = '';
                }

                continue;
            }

            $hasCodeBlockMarker = preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $marker) === 1;

            if ($hasCodeBlockMarker) {
                $codeBlockMarker = $marker[1];
                $columns = 0;

                continue;
            }

            if (self::hasUnmatchedInlineCode($line)) {
                $problems[] = $index + 1;
            }

            $next = Option::fromArraysValue($lines, $index + 1)->getOrElse('');

            if (self::hasTableCells($line, $next, $columns)) {
                $cells = count(self::cells($line));

                if (! self::isValidTableLine($cells, $next, $columns)) {
                    $problems[] = $index + 1;
                }

                if (self::startsTable($columns, $next)) {
                    $columns = $cells;
                }

                continue;
            }

            $columns = 0;

            $hasHeading = preg_match('/^ {0,3}(#{1,6})(.*)$/', $line, $heading) === 1;

            if ($hasHeading) {
                $level = strlen($heading[1]);

                if (self::hasInvalidHeading($level, $headingLevel, $heading)) {
                    $problems[] = $index + 1;
                }

                $headingLevel = $level;
            }
        }

        return array_values(array_unique($problems));
    }

    private static function hasTableCells(string $line, string $next, int $columns): bool
    {
        return str_contains($line, '|')
            && ($columns > 0 || str_starts_with(ltrim($line), '|') || self::isTableSeparator($next));
    }

    private static function isValidTableLine(int $cells, string $next, int $columns): bool
    {
        if (self::hasNoTable($columns)) {
            return self::isTableSeparator($next);
        }

        return $cells === $columns;
    }

    private static function isTableSeparator(string $line): bool
    {
        if (! self::hasTableSeparator($line)) {
            return false;
        }

        foreach (self::cells($line) as $cell) {
            if (self::hasInvalidSeparatorCell($cell)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private static function cells(string $line): array
    {
        $cells = preg_split('/(?<!\\\\)\|/', trim(trim($line), '|'));

        if ($cells === false) {
            return [''];
        }

        return $cells;
    }

    /**
     * @param  array<array-key, mixed>  $problems
     *
     * @phpstan-assert-if-true !array{} $problems
     */
    private static function hasProblems(array $problems): bool
    {
        return $problems !== [];
    }

    /**
     * @phpstan-assert-if-true !'' $marker
     */
    private static function hasCodeBlockMarker(string $marker): bool
    {
        return $marker !== '';
    }

    private static function hasTableSeparator(string $line): bool
    {
        return str_contains($line, '|');
    }

    private static function closesCodeBlock(string $line, string $marker): bool
    {
        return str_starts_with(ltrim($line), $marker) && trim($line, " `~\t") === '';
    }

    private static function hasUnmatchedInlineCode(string $line): bool
    {
        return substr_count(str_replace('\`', '', $line), '`') === 1;
    }

    private static function startsTable(int $columns, string $next): bool
    {
        return $columns === 0 && self::isTableSeparator($next);
    }

    /**
     * @param  array<array-key, mixed>  $heading
     */
    private static function hasInvalidHeading(int $level, int $headingLevel, array $heading): bool
    {
        return $level > $headingLevel + 1 || ($heading[2] !== '' && ! ctype_space($heading[2][0]));
    }

    private static function hasNoTable(int $columns): bool
    {
        return $columns === 0;
    }

    private static function hasInvalidSeparatorCell(string $cell): bool
    {
        return preg_match('/^:?-{3,}:?$/', trim($cell)) !== 1;
    }
}
