<?php

declare(strict_types=1);

namespace App\Engine\Data;

use Spatie\LaravelData;
use Spatie\LaravelData\Data;

/**
 * The journal's collection of Data, which names the cast of a model column that holds a list of one Data class.
 *
 * @template TKey of array-key
 * @template TValue
 *
 * @extends LaravelData\DataCollection<TKey, TValue>
 */
final class DataCollection extends LaravelData\DataCollection
{
    /**
     * The collection of the Data class made from the items, each item made into one through the class's from().
     *
     * @template TData of Data
     *
     * @param  class-string<TData>  $class
     * @param  array<mixed>  $items
     * @return self<int, TData>
     */
    public static function of(string $class, array $items): self
    {
        /**
         * @var self<int, TData> $collection
         */
        $collection = $class::collect($items, self::class);

        return $collection;
    }

    /**
     * The cast of a model column that holds a list of the Data class, read from and written as JSON.
     *
     * @param  class-string  $class
     * @return string
     */
    public static function asCast(string $class): string
    {
        return self::class.':'.$class;
    }
}
