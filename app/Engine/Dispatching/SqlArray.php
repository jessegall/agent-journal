<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

/**
 * A list bound to one parameter as a PostgreSQL array, for keys and numbers that hold no separator.
 */
final readonly class SqlArray
{
    /**
     * @param  list<string|int>  $values
     * @return string
     */
    public static function of(array $values): string
    {
        return '{'.implode(',', $values).'}';
    }
}
