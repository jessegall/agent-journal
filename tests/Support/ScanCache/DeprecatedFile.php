<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

/**
 * Code no rule judges and no refactor tool changes: a PHP file in a folder named `Deprecated`, a fixture aside, or
 * one whose head carries the `@deprecated` tag. Each file is asked once per process.
 */
final class DeprecatedFile
{
    /**
     * The head bytes.
     */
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

        return self::$returns[$file] ??= self::isInDeprecatedFolder($file) || self::headIsDeprecated($file);
    }

    /**
     * Whether the file lies in a folder named `Deprecated` and is no fixture.
     */
    private static function isInDeprecatedFolder(string $file): bool
    {
        return str_contains($file, '/Deprecated/') && ! str_contains($file, '/Fixtures/');
    }

    /**
     * Whether the file's first part, where its type's doc comment stands, carries the `@deprecated` tag: only that
     * part is read.
     */
    private static function headIsDeprecated(string $file): bool
    {
        $head = (string) file_get_contents($file, length: self::HEAD_BYTES);

        return str_contains($head, "\n * @deprecated");
    }
}
