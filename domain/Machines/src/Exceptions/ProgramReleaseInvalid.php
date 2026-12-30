<?php

declare(strict_types=1);

namespace Domain\Machines\Exceptions;

use UnexpectedValueException;

/**
 * Thrown when the files of a release of the machine program are not as they have to be.
 */
final class ProgramReleaseInvalid extends UnexpectedValueException
{
    /**
     * The version shipped in this journal is no version.
     */
    public static function shippedVersion(): self
    {
        return new self('The shipped machine program version is invalid.');
    }

    /**
     * The top-level Sigstore metadata names no trusted root.
     */
    public static function rootNotNamed(): self
    {
        return new self('The top-level Sigstore metadata did not name the trusted root.');
    }

    /**
     * A Sigstore metadata file has no usable version.
     */
    public static function metadataVersion(): self
    {
        return new self('The Sigstore metadata version is invalid.');
    }
}
