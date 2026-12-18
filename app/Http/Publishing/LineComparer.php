<?php

declare(strict_types=1);

namespace App\Http\Publishing;

use App\Engine\Options\Option;

/**
 * Compares two texts line by line: each line only the old text has with a minus in front, each line only the new
 * text has with a plus.
 */
final readonly class LineComparer
{
    /**
     * The changed lines, the removed ones first.
     */
    public static function changedLines(string $before, string $after): string
    {
        $beforeLines = self::linesOf($before);
        $afterLines = self::linesOf($after);
        $removedLines = array_diff($beforeLines, $afterLines);
        $addedLines = array_diff($afterLines, $beforeLines);
        $removed = array_map(static fn (string $line): string => "- {$line}", $removedLines);
        $added = array_map(static fn (string $line): string => "+ {$line}", $addedLines);

        return implode("\n", [...$removed, ...$added]);
    }

    /**
     * The text's lines; none for an empty text.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function linesOf(string $text): array
    {
        if (Option::fromText($text)->isEmpty()) {
            return [];
        }

        return explode("\n", $text);
    }
}
