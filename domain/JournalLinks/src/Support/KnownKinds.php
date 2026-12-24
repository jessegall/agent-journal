<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

/**
 * The kinds of change another journal says it understands, as this one keeps them.
 */
final class KnownKinds
{
    /**
     * How many kinds are kept.
     */
    private const int MOST = 50;

    /**
     * How a kind is written, such as message.written.
     */
    private const string KIND = '/^[a-z][a-z.-]{0,31}$/D';

    /**
     * What is a kind of the list; anything else in it is left alone.
     *
     * @param  list<mixed>  $given
     * @return list<string>
     */
    public static function of(array $given): array
    {
        $kinds = array_filter($given, self::isKind(...));

        return array_slice(array_values(array_unique($kinds)), 0, self::MOST);
    }

    /**
     * Whether the value is written as a kind is.
     */
    private static function isKind(mixed $given): bool
    {
        return is_string($given) && preg_match(self::KIND, $given) === 1;
    }
}
