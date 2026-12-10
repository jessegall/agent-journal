<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Navigation\Exceptions;

use InvalidArgumentException;

/**
 * A path inside a root folder that could reach outside it: it escapes its root with '..', starts at the root, or holds a NUL byte.
 *
 * @deprecated
 */
final class FilePathInvalid extends InvalidArgumentException
{
    public static function escapesItsRoot(string $relative): self
    {
        return new self(
            "The path {$relative} leaves its root folder: name a path inside the root folder, without '..' or a leading '/'.",
        );
    }

    public static function recursivePattern(string $pattern): self
    {
        return new self(
            "The pattern {$pattern} holds '**': name each folder level with its own '*', so its depth shows.",
        );
    }

    public static function nulByte(): self
    {
        return new self('A file path holds a NUL byte: no file is named by one.');
    }
}
