<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use RuntimeException;

/**
 * Thrown when an entry of the list of extensions is not written as one.
 */
final class UnreadableExtensionList extends RuntimeException
{
    /**
     * A file without a list of extensions.
     */
    public static function noList(): self
    {
        return new self('The file names no list of extensions.');
    }

    /**
     * An entry whose package or domain is no name of one.
     */
    public static function entry(): self
    {
        return new self('An entry is not written as an extension.');
    }
}
