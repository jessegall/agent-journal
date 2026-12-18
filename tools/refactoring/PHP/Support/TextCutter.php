<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;

/**
 * Cuts spans out of a file's text without reprinting anything around them, so the file keeps its layout: whole lines
 * a removed declaration stood on, or one item of a comma-separated list with its comma.
 */
final class TextCutter
{
    /**
     * The text with each span, given as first and last character, cut out; overlapping and repeated spans count once.
     *
     * @param  string  $code
     * @param  list<array{int, int}>  $cuts
     * @return string
     */
    public static function applied(string $code, array $cuts): string
    {
        $unique = [];

        foreach ($cuts as [$start, $end]) {
            $unique[$start] = max($end, $unique[$start] ?? $end);
        }

        krsort($unique);

        foreach ($unique as $start => $end) {
            $code = substr($code, 0, $start).substr($code, $end + 1);
        }

        return $code;
    }

    /**
     * The span of the lines from the one the first character stands on to the one the last stands on, with the
     * newline after them, when nothing else stands on those lines; else the span itself.
     *
     * @param  string  $code
     * @param  int  $start
     * @param  int  $end
     * @return array{int, int}
     */
    public static function linesOf(string $code, int $start, int $end): array
    {
        $lineStart = strrpos(substr($code, 0, $start), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;
        $lineEnd = strpos($code, "\n", $end);
        $lineEnd = $lineEnd === false ? strlen($code) - 1 : $lineEnd;
        $before = substr($code, $lineStart, $start - $lineStart);
        $after = substr($code, $end + 1, $lineEnd - $end - 1);

        if (Option::fromValue(trim($before))->isEmpty() && Option::fromValue(trim($after))->isEmpty()) {
            return [
                $lineStart,
                $lineEnd,
            ];
        }

        return [
            $start,
            $end,
        ];
    }

    /**
     * The span of one item of a comma-separated list with the comma and space that join it to the next item, or to
     * the one before when it is the last.
     *
     * @param  string  $code
     * @param  int  $start
     * @param  int  $end
     * @return array{int, int}
     */
    public static function listItemOf(string $code, int $start, int $end): array
    {
        $rest = substr($code, $end + 1);

        if (preg_match('/^\s*,\s*/', $rest, $joint) === 1) {
            return [
                $start,
                $end + strlen($joint[0]),
            ];
        }

        $head = substr($code, 0, $start);

        if (preg_match('/,\s*$/', $head, $joint) === 1) {
            return [
                $start - strlen($joint[0]),
                $end,
            ];
        }

        return [
            $start,
            $end,
        ];
    }
}
