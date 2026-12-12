<?php

declare(strict_types=1);

namespace Domain\Profiles\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a profile is refused; it has a refusal code.
 */
final class ProfileRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a profile's name that is empty or too long.
     */
    public static function invalidName(string $value): self
    {
        return new self('profile.invalid_name', "A profile's name holds 1 to 120 characters, not \"{$value}\".");
    }

    /**
     * The refusal for a folder that lies outside the project.
     */
    public static function folderOutsideProject(string $folder): self
    {
        $message = "A folder of a profile is named from the root of the project, such as docs, not \"{$folder}\".";

        return new self('profile.folder_outside_project', $message);
    }
}
