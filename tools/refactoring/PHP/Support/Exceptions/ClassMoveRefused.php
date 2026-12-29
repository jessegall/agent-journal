<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;

/**
 * A class move the shared tree cannot make: the class is not in the codebase, or the project has no place for its new
 * name.
 */
final class ClassMoveRefused extends RuntimeException
{
    /**
     * @param  string  $class
     * @return self
     */
    public static function notInCodebase(string $class): self
    {
        return new self("{$class} is not declared in the codebase, so it cannot move.");
    }

    /**
     * @param  list<string>  $words
     * @return self
     */
    public static function unpaired(array $words): self
    {
        $given = implode(' ', $words);

        return new self("Name each class with its new name, in pairs: {$given}");
    }

    /**
     * @param  string  $class
     * @return self
     */
    public static function noLocation(string $class): self
    {
        return new self("No PSR-4 prefix of the project holds {$class}, so it has no file to move to.");
    }

    /**
     * A new name outside every namespace of the extension, with the option that declares one.
     */
    public static function noPackageLocation(string $class): self
    {
        $prefix = implode('\\', array_slice(explode('\\', $class), 0, 2)).'\\';

        return new self("No PSR-4 prefix of the extension holds {$class}. Say its folder with --folder='{$prefix}=src/'.");
    }

    /**
     * A folder given for a run on the project, whose composer.json a move never changes.
     */
    public static function folderOutsideExtension(): self
    {
        return new self('--folder declares a namespace of an extension: name it with --package or --package-folder.');
    }

    /**
     * A --folder option that is not a namespace and its folder.
     */
    public static function folderUnreadable(string $option): self
    {
        return new self("Write {$option} as --folder='Domain\\New\\=src/'.");
    }
}
