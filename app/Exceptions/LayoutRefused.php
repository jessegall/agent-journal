<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A layout a reader built that breaks the catalogue: it names the part by its path of keys from the root and what is
 * wrong, and nothing of it is sent.
 */
final class LayoutRefused extends RuntimeException
{
    /** @param class-string $part */
    public static function childrenNotAllowed(string $path, string $part): self
    {
        return new self(sprintf(
            'Layout part %s (%s) holds children, which it does not take.',
            $path,
            class_basename($part),
        ));
    }

    public static function toneNotAllowed(string $path): self
    {
        return new self("Layout part {$path} breaks the tone rule: a badge takes a tone, and nothing else does.");
    }

    /** @param class-string $part */
    public static function bindingMismatch(string $path, string $part): self
    {
        return new self(sprintf(
            'Layout part %s (%s) holds a binding its style does not take, or lacks the one it needs.',
            $path,
            class_basename($part),
        ));
    }

    public static function submitOutsideForm(string $path): self
    {
        return new self("Layout part {$path} submits a form, but no form holds it.");
    }

    public static function siblingKeyRepeated(string $path, string $key): self
    {
        return new self("Layout part {$path} holds two children keyed {$key}; sibling keys must differ.");
    }

    public static function emptyKey(string $path): self
    {
        return new self("Layout part {$path} holds a child with an empty key.");
    }

    public static function tooDeep(string $path, int $limit): self
    {
        return new self(sprintf('Layout part %s sits deeper than %d parts.', $path, $limit));
    }

    public static function tooManyParts(int $limit): self
    {
        return new self(sprintf('The layout holds more than %d parts.', $limit));
    }

    public static function tooManyRows(string $path, int $rows, int $limit): self
    {
        return new self(sprintf('Collection %s holds %d rows, more than %d.', $path, $rows, $limit));
    }
}
