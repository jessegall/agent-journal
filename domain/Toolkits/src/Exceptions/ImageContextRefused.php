<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use RuntimeException;

/**
 * Thrown when a file or a name would enter a build context it may not enter, so no image is built from it.
 */
final class ImageContextRefused extends RuntimeException
{
    /**
     * Refuses a source that is a link, a folder or a special file rather than a regular file.
     */
    public static function notRegular(string $source): self
    {
        return new self("{$source} is not a regular file.");
    }

    /**
     * Refuses a destination that leaves the context or is absolute.
     */
    public static function escaping(string $destination): self
    {
        return new self("{$destination} does not stay inside the build context.");
    }

    /**
     * Refuses a second file for the same destination.
     */
    public static function duplicate(string $destination): self
    {
        return new self("{$destination} is named twice in the build context.");
    }

    /**
     * Refuses a mode other than 0644 or 0755.
     */
    public static function mode(string $destination, string $mode): self
    {
        return new self("{$destination} has the mode {$mode}, not 0644 or 0755.");
    }

    /**
     * Refuses a file whose bytes do not have their digest once copied.
     */
    public static function changed(string $destination): self
    {
        return new self("{$destination} changed while it was copied into the build context.");
    }

    /**
     * Refuses a command name that is not a plain name, or that the journal keeps for itself.
     */
    public static function exportName(string $alias): self
    {
        return new self(
            "{$alias} cannot be a command name: use letters, digits, dots, dashes and underscores, not journal-.",
        );
    }

    /**
     * Refuses a command name the base image already has, or that two tools both export.
     */
    public static function exportTaken(string $alias): self
    {
        return new self("{$alias} is already a command in the image.");
    }

    /**
     * Refuses an export whose program does not lie inside one of the parts copied in, or names a whole folder.
     */
    public static function exportOutside(string $alias, string $path): self
    {
        return new self("{$alias} points to {$path}, which is not a program inside a copied part.");
    }
}
