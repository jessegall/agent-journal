<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Exceptions\InvalidSelection;
use App\Engine\Options\Option;

/**
 * Reads arguments that may be given one by one, as a list, or both.
 */
final readonly class ArgumentReader
{
    /**
     * The single items and those of the lists, in the order given.
     *
     * @template TItem
     *
     * @param  array<array-key, TItem|list<TItem>>  $arguments
     * @return list<TItem>
     */
    public static function itemsOf(array $arguments): array
    {
        $items = [];

        foreach ($arguments as $argument) {
            array_push($items, ...self::listOf($argument));
        }

        return $items;
    }

    /**
     * The ids given, each once; refused when one is blank.
     *
     * @param  array<array-key, string|list<string>>  $arguments
     * @return list<string>
     */
    public static function idsOf(array $arguments): array
    {
        $items = self::itemsOf($arguments);
        $ids = array_unique($items);

        if (array_any($ids, static fn (string $id): bool => Option::fromValue(trim($id))->isEmpty())) {
            throw InvalidSelection::blankId();
        }

        return array_values($ids);
    }

    /**
     * The items of a list, or the one item itself; refused for an array with keys.
     *
     * @template TItem
     *
     * @param  TItem|list<TItem>  $argument
     * @return list<TItem>
     */
    private static function listOf(mixed $argument): array
    {
        if (! is_array($argument)) {
            return [$argument];
        }

        if (! array_is_list($argument)) {
            throw InvalidSelection::keyedList();
        }

        return $argument;
    }
}
