<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use Illuminate\Support\Str;

/**
 * Makes the few letters a project is known by before the number of a task: AJ for Agent Journal, WEB for Website.
 */
final class ProjectLetters
{
    /**
     * The fewest and the most characters the letters have.
     */
    public const int LETTER_MINIMUM = 2;

    public const int LETTER_LIMIT = 5;

    /**
     * The letters taken of a name that is one word.
     */
    private const int OF_ONE_WORD = 3;

    /**
     * How many choices are given at a time.
     */
    private const int GROUP = 50;

    /**
     * What a name without letters of its own is known by.
     */
    private const string FALLBACK = 'PR';

    /**
     * The letters of the name that no other project has, with a digit behind them when they are taken.
     *
     * @param  string  $name
     * @param  list<string>  $taken
     * @return string
     */
    public static function of(string $name, array $taken): string
    {
        $letters = self::lettersIn($name);

        for ($place = 1, $free = $letters; in_array($free, $taken, true);) {
            $free = self::choiceAt($letters, ++$place);
        }

        return $free;
    }

    /**
     * The letters the name can get, a group at a time: the ones without a digit first, then each next digit behind them.
     *
     * @param  string  $name
     * @param  int  $group  which group, from 0
     * @return list<string>
     */
    public static function choicesOf(string $name, int $group): array
    {
        $letters = self::lettersIn($name);
        $first = $group * self::GROUP + 1;
        $places = range($first, $first + self::GROUP - 1);

        return array_map(static fn (int $place): string => self::choiceAt($letters, $place), $places);
    }

    /**
     * The letters with the digit of their place behind them; the first place has none.
     */
    private static function choiceAt(string $letters, int $place): string
    {
        if ($place === 1) {
            return $letters;
        }

        return substr($letters, 0, self::LETTER_LIMIT - strlen((string) $place)).$place;
    }

    /**
     * The first letter of each word, or the first few of a name that is one word.
     */
    private static function lettersIn(string $name): string
    {
        $words = preg_split('/[^A-Za-z0-9]+/', Str::ascii($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) > 1) {
            $letters = implode(array_map(static fn (string $word): string => $word[0], $words));
        } else {
            $letters = substr(implode($words), 0, self::OF_ONE_WORD);
        }

        if (strlen($letters) < self::LETTER_MINIMUM) {
            return self::FALLBACK;
        }

        return strtoupper(substr($letters, 0, self::LETTER_LIMIT));
    }
}
