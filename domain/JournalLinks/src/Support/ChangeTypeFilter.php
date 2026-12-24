<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

/**
 * Filters the types of change another journal understands, as this one keeps them.
 */
final class ChangeTypeFilter
{
    /**
     * How many types are kept.
     */
    private const int MOST = 50;

    /**
     * How a type is written, such as message.written.
     */
    private const string TYPE = '/^[a-z][a-z.-]{0,31}$/D';

    /**
     * What is a type of the list; anything else in it is left alone.
     *
     * @param  list<mixed>  $given
     * @return list<string>
     */
    public static function of(array $given): array
    {
        $types = array_unique(array_filter($given, self::isType(...)));

        return array_slice($types, 0, self::MOST);
    }

    /**
     * Whether the value is written as a type is.
     */
    private static function isType(mixed $given): bool
    {
        return is_string($given) && preg_match(self::TYPE, $given) === 1;
    }
}
