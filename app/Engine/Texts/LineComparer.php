<?php

declare(strict_types=1);

namespace App\Engine\Texts;

use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Texts\Dto\ComparedLine;
use App\Engine\Texts\Dto\LineComparison;

/**
 * Compares two short texts line by line, keeping the longest run of lines both hold in the same order.
 */
final readonly class LineComparer
{
    /**
     * The most lines a text holds that is still compared; a longer one is given whole with no line marked.
     */
    public const int LINE_LIMIT = 2000;

    /**
     * The lines of both texts, marked where the other lacks them.
     */
    public function compare(string $first, string $second): LineComparison
    {
        $firstLines = self::linesOf($first);
        $secondLines = self::linesOf($second);

        if (max(count($firstLines), count($secondLines)) > self::LINE_LIMIT) {
            return new LineComparison(self::marked($firstLines, []), self::marked($secondLines, []));
        }

        $start = self::sameAtStart($firstLines, $secondLines);

        $end = self::sameAtStart(
            array_reverse(array_slice($firstLines, $start)),
            array_reverse(array_slice($secondLines, $start)),
        );

        $firstMiddle = array_slice($firstLines, $start, count($firstLines) - $start - $end);
        $secondMiddle = array_slice($secondLines, $start, count($secondLines) - $start - $end);
        [$firstApart, $secondApart] = self::apart($firstMiddle, $secondMiddle);

        return new LineComparison(
            self::marked($firstLines, self::movedBy($firstApart, $start)),
            self::marked($secondLines, self::movedBy($secondApart, $start)),
        );
    }

    /**
     * The lines of the text; none for an empty one.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function linesOf(string $text): array
    {
        if ($text === WrittenText::EMPTY_TEXT) {
            return [];
        }

        return preg_split('/\R/', $text) ?: [$text];
    }

    /**
     * How many lines both start with.
     *
     * @param  list<string>  $first
     * @param  list<string>  $second
     * @return int
     */
    private static function sameAtStart(array $first, array $second): int
    {
        $most = min(count($first), count($second));
        $same = 0;

        while ($same < $most && $first[$same] === $second[$same]) {
            $same++;
        }

        return $same;
    }

    /**
     * The places of the lines of each side that are not part of the longest run both hold.
     *
     * @param  list<string>  $first
     * @param  list<string>  $second
     * @return array{list<int>, list<int>}
     */
    private static function apart(array $first, array $second): array
    {
        $lengths = self::lengthsFromEnd($first, $second);
        $firstApart = [];
        $secondApart = [];
        $one = 0;
        $other = 0;

        while ($one < count($first) && $other < count($second)) {
            if ($first[$one] === $second[$other]) {
                $one++;
                $other++;
            } elseif ($lengths[$one + 1][$other] >= $lengths[$one][$other + 1]) {
                $firstApart[] = $one++;
            } else {
                $secondApart[] = $other++;
            }
        }

        return [
            [...$firstApart, ...self::placesFrom($one, $first)],
            [...$secondApart, ...self::placesFrom($other, $second)],
        ];
    }

    /**
     * For each pair of places, how long the longest run both hold is from there to the end.
     *
     * @param  list<string>  $first
     * @param  list<string>  $second
     * @return array<int, array<int, int>>
     */
    private static function lengthsFromEnd(array $first, array $second): array
    {
        $lengths = [count($first) => array_fill(0, count($second) + 1, 0)];

        for ($one = count($first) - 1; $one >= 0; $one--) {
            $row = [count($second) => 0];

            for ($other = count($second) - 1; $other >= 0; $other--) {
                $row[$other] = self::lengthFrom($first, $one, $second, $other, $lengths, $row);
            }

            $lengths[$one] = $row;
        }

        return $lengths;
    }

    /**
     * The places from one up to the count.
     *
     * @param  int  $from
     * @param  list<string>  $lines
     * @return list<int>
     */
    private static function placesFrom(int $from, array $lines): array
    {
        $count = count($lines);

        if ($from >= $count) {
            return [];
        }

        return range($from, $count - 1);
    }

    /**
     * The places counted from further on.
     *
     * @param  list<int>  $places
     * @param  int  $by
     * @return list<int>
     */
    private static function movedBy(array $places, int $by): array
    {
        return array_map(static fn (int $place): int => $place + $by, $places);
    }

    /**
     * The lines, each marked when its place is among the different ones.
     *
     * @param  list<string>  $lines
     * @param  list<int>  $different
     * @return list<ComparedLine>
     */
    private static function marked(array $lines, array $different): array
    {
        $isDifferent = array_fill_keys($different, true);
        $marked = [];

        foreach ($lines as $place => $line) {
            $marked[] = new ComparedLine($line, isset($isDifferent[$place]));
        }

        return $marked;
    }

    /**
     * The length of the shared lines from this place.
     *
     * @param  list<string>  $first
     * @param  int  $one
     * @param  list<string>  $second
     * @param  int  $other
     * @param  array<int, array<int, int>>  $lengths
     * @param  array<int, int>  $row
     * @return int
     */
    private static function lengthFrom(
        array $first,
        int $one,
        array $second,
        int $other,
        array $lengths,
        array $row,
    ): int {
        if ($first[$one] === $second[$other]) {
            return $lengths[$one + 1][$other + 1] + 1;
        }

        return max($lengths[$one + 1][$other], $row[$other + 1]);
    }
}
