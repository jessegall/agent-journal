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
    public const int SHORTEST = 2;

    /**
     * The longest.
     */
    public const int LONGEST = 5;

    /**
     * The letters taken of a name that is one word.
     */
    private const int OF_ONE_WORD = 3;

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

        for ($digit = 2, $free = $letters; in_array($free, $taken, true); $digit++) {
            $free = substr($letters, 0, self::LONGEST - strlen((string) $digit)).$digit;
        }

        return $free;
    }

    /**
     * The first letter of each word, or the first few of a name that is one word.
     */
    private static function lettersIn(string $name): string
    {
        $words = preg_split('/[^A-Za-z0-9]+/', Str::ascii($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $letters = count($words) > 1
            ? implode('', array_map(static fn (string $word): string => $word[0], $words))
            : substr(implode('', $words), 0, self::OF_ONE_WORD);

        if (strlen($letters) < self::SHORTEST) {
            return self::FALLBACK;
        }

        return strtoupper(substr($letters, 0, self::LONGEST));
    }
}
