<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * Every named constructor of a child, and those a parent's relation fills the parent of, so a constructor that names
 * no parent fails the run instead of being left without a create method.
 */
final class ChildConstructorList
{
    /** @var array<string, true> */
    public static array $seen = [];

    /** @var array<string, true> */
    public static array $bound = [];

    /**
     * @return list<string>
     */
    public static function unbound(): array
    {
        $unbound = array_keys(array_diff_key(self::$seen, self::$bound));
        sort($unbound);

        return $unbound;
    }
}
