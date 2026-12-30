<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Exceptions;

use RuntimeException;

/**
 * Thrown when the packed files of an extension cannot be read.
 */
final class ExtensionFilesUnreadable extends RuntimeException
{
    /**
     * The packed files are not a compressed archive.
     */
    public static function cannotBeUnpacked(): self
    {
        return new self('The files of the extension cannot be unpacked.');
    }
}
