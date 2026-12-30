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
        return new self('Name the extension and its new name (vendor/old vendor/new), or its root and new root.');
    }

    /**
     * A root of one extension name and a new root of another, which only a rename of the package can give.
     */
    public static function otherName(string $old, string $new): self
    {
        return new self("{$old} and {$new} end in two names: rename the package first, then add the maker.");
    }

    /**
     * A root that the extension's composer.json does not declare for its name.
     */
    public static function rootNotDeclared(string $root): self
    {
        return new self("composer.json of the extension declares no namespace {$root}.");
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
