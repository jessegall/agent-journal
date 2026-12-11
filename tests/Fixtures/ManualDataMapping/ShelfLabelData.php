<?php

declare(strict_types=1);

namespace Tests\Fixtures\ManualDataMapping;

use Spatie\LaravelData\Data;

/**
 * A label on a shelf.
 */
final class ShelfLabelData extends Data
{
    public function __construct(public readonly string $name, public readonly string $text) {}

    /**
     * The labels of the names and texts, built one at a time.
     *
     * @param  array<string, string>  $texts
     * @return list<self>
     */
    public static function listOf(array $texts): array
    {
        $list = [];

        foreach ($texts as $name => $text) {
            $list[] = new self($name, $text);
        }

        return $list;
    }

    /**
     * The names of the labels, upper-cased by the class's own helper: no label is made, so the rule leaves it.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public static function shoutedNames(array $names): array
    {
        return array_map(self::shoutedOf(...), $names);
    }

    /**
     * A name upper-cased.
     */
    private static function shoutedOf(string $name): string
    {
        return strtoupper($name);
    }
}
