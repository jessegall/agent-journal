<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

/**
 * How two journals write the id of a message or a member to each other.
 */
final class SharedId
{
    private const string FORM = '/^[0-9a-z]{26}$/iD';

    /**
     * Whether the value is written as an id is.
     */
    public static function isOne(mixed $given): bool
    {
        return is_string($given) && preg_match(self::FORM, $given) === 1;
    }
}
