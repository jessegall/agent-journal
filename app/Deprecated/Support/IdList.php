<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use Illuminate\Support\Arr;

/**
 * Ids a method was given one by one, in lists or in lists of lists, as one flat list.
 *
 * @deprecated
 */
final class IdList
{
    /**
     * @param  string|array<array-key, mixed>  ...$ids
     * @return list<string>
     */
    public static function flatten(array|string ...$ids): array
    {
        $flat = Arr::flatten($ids);
        $texts = array_map(strval(...), $flat);

        return array_values($texts);
    }

    /**
     * Whether any id is given, once the lists are flattened.
     *
     * @param  string|array<array-key, mixed>  ...$ids
     */
    public static function hasAny(array|string ...$ids): bool
    {
        return self::flatten(...$ids) !== [];
    }

    /**
     * Whether the id is one of these, once the lists are flattened.
     *
     * @param  string|array<array-key, mixed>  ...$ids
     */
    public static function contains(string|null $id, array|string ...$ids): bool
    {
        return in_array($id, self::flatten(...$ids), true);
    }
}
