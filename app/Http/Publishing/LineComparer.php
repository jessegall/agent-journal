<?php

declare(strict_types=1);

namespace App\Http\Publishing;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Compares two texts line by line: each line only the old text has with a minus in front, each line only the new
 * text has with a plus.
 */
final readonly class LineComparer
{
    /**
     * The changed lines, the removed ones first; a text that is none has no lines.
     *
     * @param  Option<string>  $before
     * @param  Option<string>  $after
     * @return string
     */
    public static function changedLines(Option $before = new None(), Option $after = new None()): string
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
     * The text's lines; none for no text or an empty one.
     *
     * @param  Option<string>  $text
     * @return list<string>
     */
    private static function linesOf(Option $text = new None()): array
    {
        return $text->flatMap(Option::fromValue(...))
            ->map(explode("\n", ?))
            ->getOrElse([]);
    }
}
