<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * Joins patterns of test names into PHPUnit name filters, as few as fit: each stays within the length PCRE compiles,
 * since a filter that fails to compile matches no test at all.
 */
final readonly class NameFilters
{
    /**
     * The longest filter, in characters.
     */
    private const int LONGEST = 12000;

    /**
     * @param  list<string>  $patterns
     * @param  int  $longest
     * @return list<string>
     */
    public static function of(array $patterns, int $longest = self::LONGEST): array
    {
        return array_keys(self::counted($patterns, $longest));
    }

    /**
     * How many of the patterns each filter holds.
     *
     * @param  list<string>  $patterns
     * @param  int  $longest
     * @return array<string, int>
     */
    public static function counted(array $patterns, int $longest = self::LONGEST): array
    {
        $groups = [];
        $group = [];

        foreach (array_unique($patterns) as $pattern) {
            $isFull = $group !== [] && strlen(implode('|', [...$group, $pattern])) + 2 > $longest;

            if ($isFull) {
                $groups[] = $group;

                $group = [];
            }

            $group[] = $pattern;
        }

        if ($group !== []) {
            $groups[] = $group;
        }

        $filters = array_map(static fn (array $found): string => '('.implode('|', $found).')', $groups);

        return array_combine($filters, array_map(count(...), $groups));
    }
}
