<?php

declare(strict_types=1);

namespace Domain\Profiles\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a profile is refused; it has a refusal code.
 */
final class ProfileRefused extends RuntimeException
{
    /**
     * @param  string  $field  the field of the profile's form the refusal is about
     */
    private function __construct(public readonly string $refusal, public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a profile's name that is empty or too long.
     */
    public static function invalidName(string $value): self
    {
        return new self('profile.invalid_name', 'name', "A profile's name holds 1 to 120 characters, not \"{$value}\".");
    }

    /**
     * The refusal for a folder that lies outside the project.
     */
    public static function folderOutsideProject(string $folder): self
    {
        $message = "A folder of a profile is named from the root of the project, such as docs, not \"{$folder}\".";

        return new self('profile.folder_outside_project', 'folders', $message);
    }

    /**
     * The refusal for a requirement whose line holds several commands, or none that can be read.
     */
    public static function requirementNotOneCommand(string $command): self
    {
        $message = "A check is one command, and \"{$command}\" is not. Make a check of each command.";

        return new self('profile.requirement_not_one_command', 'requirements', $message);
    }

    /**
     * The refusal for changing a profile the journal uses itself, which nobody is shown.
     */
    public static function hidden(): self
    {
        return new self('profile.hidden', 'name', 'There is no such profile.');
    }

    /**
     * The refusal for two requirements of one name.
     */
    public static function requirementNameTaken(string $name): self
    {
        return new self('profile.requirement_name_taken', 'requirements', "Two checks are called \"{$name}\". Give each its own name.");
    }
}
