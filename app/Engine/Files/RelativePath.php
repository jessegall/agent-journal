<?php

declare(strict_types=1);

namespace App\Engine\Files;

/**
 * The rule every path from outside keeps to before the journal writes or reads it in a folder.
 */
final class RelativePath
{
    /**
     * The characters no path may hold: another separator, and the one that ends a path for the system.
     */
    private const string REFUSED_CHARACTERS = "\\\0";

    /**
     * Whether the path stays inside its folder: relative, with a name in every part, and without a drive.
     */
    public static function staysInside(string $path): bool
    {
        $hasNamelessPart = array_any(explode('/', $path), self::isNameless(...));
        $hasRefusedCharacter = strpbrk($path, self::REFUSED_CHARACTERS) !== false;
        $hasDrive = preg_match('/^[A-Za-z]:/', $path) === 1;

        return ! $hasNamelessPart && ! $hasRefusedCharacter && ! $hasDrive;
    }

    /**
     * Whether the part names no file or folder: it is empty, the folder itself or the one above it.
     */
    private static function isNameless(string $part): bool
    {
        return strlen($part) === 0 || $part === '.' || $part === '..';
    }
}
