<?php

declare(strict_types=1);

namespace App\Http\Examples;

/**
 * The id of a made-up record, which no record of the journal can have.
 */
final class ExampleId
{
    private const string PREFIX = 'example:';

    /**
     * An id alone, or behind the type of its record.
     */
    private const string PATTERN = '/^(?:[a-z][a-z0-9_-]*[:\/])?example:[a-z0-9-]+$/';

    /**
     * The id of the made-up record with the key.
     */
    public static function of(string $key): string
    {
        return self::PREFIX.$key;
    }

    /**
     * Whether the value is the id of a made-up record.
     */
    public static function is(mixed $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1;
    }

    /**
     * The key of the record in its id; an id of another kind as it is.
     */
    public static function keyIn(string $id): string
    {
        return str_replace(self::PREFIX, '', $id);
    }
}
