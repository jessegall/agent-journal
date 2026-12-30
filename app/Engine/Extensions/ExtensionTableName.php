<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

/**
 * The one rule for the tables of an extension: its key with underscores, alone or followed by an underscore.
 */
final class ExtensionTableName
{
    /**
     * A name written with nothing a database takes for more than a name.
     */
    private const string PLAIN_NAME = '~^[a-z][a-z0-9_]*$~D';

    /**
     * What the tables of the extension of the key begin with.
     */
    public static function prefixOf(string $key): string
    {
        return str_replace('-', '_', $key);
    }

    /**
     * Whether the table is one of the extension of the key.
     */
    public static function belongsTo(string $table, string $key): bool
    {
        $prefix = self::prefixOf($key);

        return $table === $prefix || str_starts_with($table, "{$prefix}_");
    }

    /**
     * Whether a table could be of both extensions.
     */
    public static function clash(string $key, string $other): bool
    {
        return self::belongsTo(self::prefixOf($key), $other) || self::belongsTo(self::prefixOf($other), $key);
    }

    /**
     * Whether the table is one of the extension of the key and written as a plain name.
     */
    public static function isPlainNameOf(string $table, string $key): bool
    {
        return preg_match(self::PLAIN_NAME, $table) === 1 && self::belongsTo($table, $key);
    }
}
