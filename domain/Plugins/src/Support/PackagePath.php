<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Files\RelativePath;

/**
 * The rule every path and file pattern of a plugin keeps to.
 */
final class PackagePath
{
    /**
     * Whether the path stays inside its folder and names nothing hidden.
     */
    public static function isSafe(string $path): bool
    {
        $hasHiddenName = array_any(explode('/', $path), str_starts_with(?, '.'));

        return RelativePath::staysInside($path) && ! $hasHiddenName;
    }

    /**
     * Whether the value is a file pattern that stays inside the project.
     */
    public static function isPattern(mixed $value): bool
    {
        return is_string($value) && self::isSafe($value);
    }
}
