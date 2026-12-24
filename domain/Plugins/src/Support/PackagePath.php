<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

/**
 * The rule every path and file pattern of a plugin keeps to.
 */
final class PackagePath
{
    /**
     * Whether the path stays inside its folder: relative, without a step up and without a hidden or empty part.
     */
    public static function isSafe(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return false;
        }

        return array_all(
            explode('/', $path),
            static fn (string $part): bool => $part !== '' && ! str_starts_with($part, '.'),
        );
    }

    /**
     * Whether the value is a file pattern that stays inside the project.
     */
    public static function isPattern(mixed $value): bool
    {
        return is_string($value) && self::isSafe($value);
    }
}
