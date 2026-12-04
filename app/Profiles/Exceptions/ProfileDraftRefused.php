<?php

declare(strict_types=1);

namespace App\Profiles\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Profiles\Data\ProfileKey;
use App\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;
use Throwable;

final class ProfileDraftRefused extends RuntimeException implements CommandRefusal
{
    /**
     * @use ThrowsLater<ProfileDraftRefused>
     */
    use ThrowsLater;

    public static function scriptEditorNotBound(): self
    {
        return new self('This agent has no active script editor for that profile.');
    }

    public static function savePermissionExpired(): self
    {
        return new self('Save permission expired. Ask the owner to approve saving the current working version.');
    }

    public static function noScriptEditorAccount(): self
    {
        return new self('Sign in to a driver account to start the script editor.');
    }

    public static function settingsChanged(): self
    {
        return new self('The profile settings changed. Reload the current settings before applying your changes.');
    }

    public static function emptySettings(): self
    {
        return new self('Save a profile settings draft before applying it.');
    }

    public static function invalidDriverDefaults(string $driver): self
    {
        return new self("Choose a model and effort that {$driver} offers, or choose to inherit its defaults.");
    }

    public static function stale(ProfileKey $profile, int $expected, int $actual): self
    {
        return new self("Draft {$profile} is at revision {$actual}, but revision {$expected} was requested.");
    }

    public static function changedText(): self
    {
        return new self('The draft changed. Read the current working copy before editing again.');
    }

    public static function templateCommandConflict(string $name): self
    {
        return new self("The draft and template define different commands named {$name}.");
    }

    public static function templateMissing(): self
    {
        return new self('This script template is no longer available.');
    }

    public static function invalidScenario(): self
    {
        return new self('Use a recorded hook or an exported event in each rehearsal step.');
    }

    public static function invalidScript(ProfileKey $profile): self
    {
        return new self("Correct the problems in the script for {$profile} before running it.");
    }

    public static function invalidCommand(string $key): self
    {
        return new self("The command definition {$key} is invalid.");
    }

    public static function oversized(): self
    {
        return new self('The profile draft is too large.');
    }

    public static function invalidExpectation(string $option): self
    {
        return new self("Expected a draft revision as profile=revision, received {$option}.");
    }

    public static function unreadable(string $path, Throwable|null $cause = null): self
    {
        return new self("The draft file {$path} could not be read.", previous: $cause);
    }
}
