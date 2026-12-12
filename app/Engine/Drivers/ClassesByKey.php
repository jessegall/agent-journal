<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Exceptions\ProgramKeyTaken;

/**
 * Puts classes under the key each is stored under, and refuses two of one key.
 */
final class ClassesByKey
{
    /**
     * The classes by their key, in the order they are listed.
     *
     * @template T of object
     *
     * @param  list<class-string<T>>  $classes
     * @param  callable(class-string<T>): string  $keyOf
     * @return array<string, class-string<T>>
     */
    public static function of(array $classes, callable $keyOf): array
    {
        $byKey = [];

        foreach ($classes as $class) {
            $key = $keyOf($class);
            $holder = $byKey[$key] ?? null;

            if ($holder !== null) {
                throw ProgramKeyTaken::by($key, $holder, $class);
            }

            $byKey[$key] = $class;
        }

        return $byKey;
    }
}
