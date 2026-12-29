<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;

/**
 * A rename of an extension that cannot be made without guessing.
 */
final class ExtensionRenameRefused extends RuntimeException
{
    /**
     * A word that is no Composer package name.
     */
    public static function noPackageName(string $name): self
    {
        return new self("{$name} is no package name: write it as vendor/name.");
    }

    /**
     * Not the two names a rename takes.
     */
    public static function namesMissing(): self
    {
        return new self('Name the extension and its new name: rename-extension vendor/old vendor/new.');
    }

    /**
     * A run on the project, which is no extension.
     */
    public static function onProject(): self
    {
        return new self('rename-extension works on an extension: run it with the names of the extension.');
    }

    /**
     * A newest migration whose name starts with no date, so the next one cannot follow it.
     */
    public static function migrationUndated(string $start): self
    {
        return new self("No migration can follow {$start}: the names of its migrations start with a date such as 2027_01_01_000000.");
    }

    /**
     * A name of one word, whose one writing stands for two new ones.
     */
    public static function writingTwice(string $old, string $first, string $second): self
    {
        return new self("{$old} would become both {$first} and {$second}, so a text cannot tell them apart. Rename it by hand.");
    }
}
