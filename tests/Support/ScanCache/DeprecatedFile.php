<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

/**
 * Code no rule judges and no refactor tool changes: a PHP file in a folder named `Deprecated`, a fixture aside, or
 * one whose head carries the `@deprecated` tag. Each file is asked once per process.
 */
final class DeprecatedFile
{
    private const int HEAD_BYTES = 16384;

    /**
     * @var array<string, bool>
     */
    private static array $returns = [];

    /**
     * Whether the file is old code.
     */
    public static function is(string $file): bool
    {
        if (! str_ends_with($file, '.php')) {
            return false;
        }

        return self::$returns[$file] ??= self::isInDeprecatedFolder($file)
            || self::isMarked((string) file_get_contents($file, length: self::HEAD_BYTES));
    }

    /**
     * Whether the file is old code, told by the code it holds, for a reader that has the code of the file already.
     */
    public static function isOldCode(string $file, string $code): bool
    {
        if (! str_ends_with($file, '.php')) {
            return false;
        }

        return self::$returns[$file] ??= self::isInDeprecatedFolder($file)
            || self::isMarked(substr($code, 0, self::HEAD_BYTES));
    }

    /**
     * Whether the file lies in a folder named `Deprecated` and is no fixture.
     */
    private static function isInDeprecatedFolder(string $file): bool
    {
        return str_contains($file, '/Deprecated/') && ! str_contains($file, '/Fixtures/');
    }

    /**
     * Whether the first part of a file, where its type's doc comment stands, carries the `@deprecated` tag.
     */
    private static function isMarked(string $head): bool
    {
        return str_contains($head, "\n * @deprecated");
    }
}
