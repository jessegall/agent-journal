<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ProposedCodeData;

/**
 * Puts two texts together line by line, marking what was added and what was removed.
 */
final readonly class LineDiff
{
    /**
     * The new text with the lines the old one held and the new one does not, in their places.
     *
     * @param  string  $after
     * @param  Option<string>  $before
     * @return ProposedCodeData
     */
    public static function between(string $after, Option $before = new None()): ProposedCodeData
    {
        $old = $before->map(explode("\n", ?))->getOrElse([]);
        $new = explode("\n", $after);

        $common = self::commonLengths($old, $new);

        $lines = [];
        $added = [];
        $removed = [];

        $at = 0;
        $to = 0;

        while ($at < count($old) || $to < count($new)) {
            $isKept = $at < count($old) && $to < count($new) && $old[$at] === $new[$to];

            $isRemoved = ! $isKept
                && $at < count($old)
                && ($to >= count($new) || $common[$at + 1][$to] >= $common[$at][$to + 1]);

            if ($isRemoved) {
                $lines[] = $old[$at++];

                $removed[] = count($lines);

                continue;
            }

            $lines[] = $new[$to++];

            if ($isKept) {
                $at++;

                continue;
            }

            $added[] = count($lines);
        }

        return new ProposedCodeData(implode("\n", $lines), $added, $removed);
    }

    /**
     * How long the longest run of shared lines is from each pair of places on.
     *
     * @param  list<string>  $old
     * @param  list<string>  $new
     * @return array<int, array<int, int>>
     */
    private static function commonLengths(array $old, array $new): array
    {
        $lengths = array_fill(0, count($old) + 1, array_fill(0, count($new) + 1, 0));

        for ($at = count($old) - 1; $at >= 0; $at--) {
            for ($to = count($new) - 1; $to >= 0; $to--) {
                $lengths[$at][$to] = $old[$at] === $new[$to]
                    ? $lengths[$at + 1][$to + 1] + 1
                    : max($lengths[$at + 1][$to], $lengths[$at][$to + 1]);
            }
        }

        return $lengths;
    }
}
