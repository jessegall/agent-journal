<?php

declare(strict_types=1);

namespace App\Access\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sessions\Support\StartProfileKey;
use InvalidArgumentException;

/**
 * A proposal whose resolved policy breaks a limit, refused before anything is activated.
 */
final class ProfilePolicyRefused extends InvalidArgumentException implements CommandRefusal
{
    public static function readOnlyCeiling(StartProfileKey $key): self
    {
        return new self(
            sprintf(
                'Profile %s is a read-only subagent that would change workspace files; a profile that changes the workspace must be a writing-subagent.',
                $key,
            ),
        );
    }

    public static function dispatchConflict(StartProfileKey $key): self
    {
        return new self("Profile {$key} has conflicting subagent dispatch settings: native subagents need journal subagents, and journal subagents cannot be on while the dispatch command is refused.");
    }

    public static function protectedArea(StartProfileKey $key): self
    {
        return new self("Profile {$key} grants access to a protected resource, which no policy grants.");
    }

    public static function unknownOperation(StartProfileKey $key, string $operation): self
    {
        return new self("Profile {$key} names the operation {$operation}, which no trusted owner declares.");
    }

    public static function unknownCommand(StartProfileKey $key, string $command): self
    {
        return new self("Profile {$key} denies {$command}, which is no registered application command.");
    }

    public static function conflictingCondition(StartProfileKey $key, string $condition): self
    {
        return new self("Profile {$key} defines the stop condition {$condition} twice, differently.");
    }

    public static function repeatedKey(StartProfileKey $key): self
    {
        return new self("The proposal defines profile {$key} twice.");
    }
}
